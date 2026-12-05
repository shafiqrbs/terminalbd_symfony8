<?php

namespace App\Business\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use DateTime;
use App\Business\Entity\BusinessParticular;
use Knp\Snappy\Pdf;
use App\Tool\Entity\GlobalOption;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DefaultController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function indexAction()
    {
        $globalOption = $this->getUser()->getGlobalOption();

        /* @var GlobalOption $globalOption */

        $globalOption = $this->getUser()->getGlobalOption();
        $em = $this->em;
	    $data = $_REQUEST;
	    $datetime = new DateTime("now");
	    $data['startDate'] = $datetime->format('Y-m-d');
	    $data['endDate'] = $datetime->format('Y-m-d');

        $user = $this->getUser();
        $salesCashOverview = $em->getRepository( \App\Business\Entity\BusinessInvoice::class )->reportSalesOverview($user,$data);
        $purchaseCashOverview = $em->getRepository(\App\Business\Entity\BusinessPurchase::class)->reportPurchaseOverview($user,$data);
	    $transactionMethods = [1];
	    $transactionCashOverview = $this->em->getRepository(\App\Accounting\Entity\AccountCash::class)->cashOverview( $this->getUser(),$transactionMethods,$data);
	    $expenditureOverview = $em->getRepository(\App\Accounting\Entity\Expenditure::class)->expenditureOverview($user,$data);

	    $startMonthDate = $datetime->format('Y-m-01 00:00:00');
	    $endMonthDate = $datetime->format('Y-m-t 23:59:59');
	    $monthlySales = $this->em->getRepository( \App\Business\Entity\BusinessInvoice::class )->monthlySales($user,$data = [ 'startDate' =>$startMonthDate, 'endDate' =>$endMonthDate]);
	    $monthlyPurchase = $this->em->getRepository(\App\Business\Entity\BusinessPurchase::class)->monthlyPurchase($user,$data = ['startDate' => $startMonthDate,'endDate' => $endMonthDate]);

	    $monthlySalesArr = [];
	    foreach($monthlySales as $row) {
		    $monthlySalesArr[$row['month']] = $row['total'];
	    }
	    $monthlyPurchaseArr = [];
	    foreach($monthlyPurchase as $row) {
		    $monthlyPurchaseArr[$row['month']] = $row['total'];
	    }
        $config = $globalOption->getBusinessConfig();
        $view = !empty($config->getBusinessModel()) ? $config->getBusinessModel() : 'index';
        return $this->render("Business/Default/index.html.twig", [
            'option'                    => $user->getGlobalOption() ,
            'globalOption'              => $globalOption,
            'transactionCashOverviews'  => $transactionCashOverview,
            'expenditureOverview'       => $expenditureOverview ,
            'salesCashOverview'         => $salesCashOverview ,
            'purchaseCashOverview'      => $purchaseCashOverview ,
            'monthlyPurchase'           => $monthlyPurchaseArr ,
            'monthlySales'              => $monthlySalesArr ,
            'searchForm'                => $data ,
        ]);
    }

    public function pdfTodaySalesAction()
    {
        $em = $this->em;
        $data = $_REQUEST;
        $user = $this->getUser();
        $config = $user->getGlobalOption()->getBusinessConfig();
        $salesTotalTransactionOverview = $em->getRepository('BusinessBundle:BusinessTreatmentPlan')->transactionOverview($config,$data);
        $html = $this->renderView(
            'Business/Default/today-sales-overview.html.twig', [
                'salesOverview' => $salesTotalTransactionOverview,
                'previousSalesTransactionOverview' => '',
                'assignDoctors' => '',
                'searchForm' => $data,
            ]
        );
        $wkhtmltopdfPath = 'xvfb-run --server-args="-screen 0, 1280x1024x24" /usr/bin/wkhtmltopdf --use-xserver';
        $snappy          = new Pdf($wkhtmltopdfPath);
        $pdf             = $snappy->getOutputFromHtml($html);
        $fileName ='sales-overview-'.date('d-m-Y').'.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.$fileName.'"');
        echo $pdf;
        return new Response('');
    }

    public function copyToBusinessParticularAction(GlobalOption $option)
    {
        $em = $this->em;
        set_time_limit(0);
        ignore_user_abort(true);
        $config = $option->getMedicineConfig();

        $globalOption = $this->getUser()->getGlobalOption();
        $existConfig = $globalOption->getBusinessConfig();

        $entities = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->findBy(['businessConfig'=> $config]);

        /* @var $entity BusinessParticular */

        foreach ($entities as $entity){

            $newEntity = new BusinessParticular();
            $newEntity->setBusinessConfig($existConfig);
            $newEntity->setName($entity->getName());
            $newEntity->setStatus(1);
            $newEntity->setBusinessParticularType($entity->getBusinessParticularType());
            $newEntity->setCategory($entity->getCategory());
            $newEntity->setSlug($entity->getSlug());
            $newEntity->setUnit($entity->getUnit());
            $em->persist($newEntity);
            $em->flush();

        }
        return $this->redirect($this->generateUrl('homepage'));

    }

    /**
     * Recalculates every product's purchase, return and adjustment totals
     * from their lines. POST only, with a CSRF token from the confirm form on
     * the stock list: it used to run on a plain GET link, so any request to
     * the URL rewrote the whole store's stock.
     */
    #[IsGranted('ROLE_DOMAIN')]
    public function updateRemainingQuantityAction(Request $request){

        if (!$this->isCsrfTokenValid('business_stock_reset', (string) $request->request->get('_token'))) {
            $this->addFlash('notice', 'The reset request has expired. Please try again');
            return $this->redirect($this->generateUrl('business_stock'));
        }

        set_time_limit(0);
        ignore_user_abort(true);
        $globalOption = $this->getUser()->getGlobalOption();
        $config = $globalOption->getBusinessConfig();
        $this->em->getRepository(BusinessParticular::class)->updateBusinessRemainingQuantityReset($config->getId());
        $this->addFlash('success', 'Stock quantities have been recalculated');
        return $this->redirect($this->generateUrl('business_stock'));
    }




}
