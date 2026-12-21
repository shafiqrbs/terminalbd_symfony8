<?php

namespace App\Bindu\Controller;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use App\Tool\Service\ToolManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use DateTime;
use App\Tool\Event\PasswordChangeSmsEvent;
use Exception;
use App\Accounting\Entity\AccountCash;
use App\Accounting\Entity\AccountSales;
use App\Medicine\Entity\MedicineConfig;
use App\Medicine\Entity\MedicineParticular;
use App\Medicine\Entity\MedicineParticularType;
use App\Medicine\Entity\MedicineStock;
use App\Medicine\Entity\MedicineVendor;
use App\User\Entity\Profile;
use App\User\Entity\User;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Gregwar\Image\Image;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Report\Entity\AppsApi;

class ApiPoskeeperController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ToolManager $toolManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }


    public function checkApiValidation($request)
    {
        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        $unique = $request->headers->get('X-API-SECRET');
        $setup = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->findOneBy(['uniqueCode' => $unique,'status'=> 1]);
        if (!empty($setup) and $request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            return $setup;
        }
        return "invalid";
    }

    /**
     * Form fields, or a raw JSON body when no form fields were sent.
     * $withQuery also merges query-string params underneath (replaces $_REQUEST).
     * A JSON "content" sent as an array/object is re-encoded to the string the repositories expect.
     */
    private function getRequestData(Request $request, bool $withQuery = false): array
    {
        $data = $request->request->all();
        if (empty($data) && $request->getContent() !== '') {
            $json = json_decode($request->getContent(), true);
            $data = is_array($json) ? $json : [];
        }
        if ($withQuery) {
            $data = array_merge($request->query->all(), $data);
        }
        if (isset($data['content']) && is_array($data['content'])) {
            $data['content'] = json_encode($data['content']);
        }
        return $data;
    }

    public function checkApiLoginValidation($request)
    {
        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        if ($request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            return "success";
        }
        return "invalid";
    }

    public function appsAction(Request $request)
    {

        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        if ($request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            $data =$this->em->getRepository(\App\Tool\Entity\AppModule::class)->getAndroidAppModules();
        }else{
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($data));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;

    }

    public function setupAction(Request $request)
    {

        $formData = $this->getRequestData($request);
        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        $uniqueCode = $formData['uniqueCode'];
        $mobile = $formData['mobile'];
        $deviceId = $formData['deviceId'];
        $data = [];
        $entity = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->findOneBy(['uniqueCode' => $uniqueCode,'mobile' => $mobile,'status'=>1]);
        if (empty($entity) and $request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{

            /* @var $entity GlobalOption */

            $device = $this->em->getRepository(\App\Tool\Entity\AndroidDeviceSetup::class)->insert($entity,$deviceId);
            if($device) {
                $address = '';
                $vatRegNo = '';
                $vatPercentage = '';
                $vatEnable = '';
                $printFooter = "";
                if ($entity->getMainApp()->getSlug() == "miss") {
                    $address = $entity->getMedicineConfig()->getAddress();
                    $vatPercentage = $entity->getMedicineConfig()->getVatPercentage();
                    $vatRegNo = $entity->getMedicineConfig()->getVatRegNo();
                    $vatEnable = $entity->getMedicineConfig()->isVatEnable();
                    $footerMessage = $entity->getMedicineConfig()->getPrintFooterText();
                    if($footerMessage){
                        $printFooter = $footerMessage;
                    }else{
                        $printFooter = "Thanks For Visiting our pharmacy";
                    }
                } elseif ($entity->getMainApp()->getSlug() == "business") {
                    $address = $entity->getBusinessConfig()->getAddress();
                    $vatPercentage = $entity->getBusinessConfig()->getVatPercentage();
                    $vatRegNo = $entity->getBusinessConfig()->getVatRegNo();
                    $vatEnable = $entity->getBusinessConfig()->getVatEnable();
                    $footerMessage = $entity->getBusinessConfig()->getPrintFooterText();
                    if($footerMessage){
                        $printFooter = $footerMessage;
                    }else{
                        $printFooter = "Thanks For Visiting our business store";
                    }
                } elseif ($entity->getMainApp()->getSlug() == "restaurant") {
                    $address = $entity->getRestaurantConfig()->getAddress();
                    $vatPercentage = $entity->getRestaurantConfig()->getVatPercentage();
                    $vatRegNo = $entity->getRestaurantConfig()->getVatRegNo();
                    $vatEnable = $entity->getRestaurantConfig()->getVatEnable();
                    $footerMessage = $entity->getRestaurantConfig()->getPrintFooterText();
                    if($footerMessage){
                        $printFooter = $footerMessage;
                    }else{
                        $printFooter = "Thanks For Visiting our restaurant";
                    }
                } elseif ($entity->getMainApp()->getSlug() == "inventory") {
                    $address = $entity->getInventoryConfig()->getAddress();
                    $vatPercentage = $entity->getInventoryConfig()->getVatPercentage();
                    $vatRegNo = $entity->getInventoryConfig()->getVatRegNo();
                    $vatEnable = $entity->getInventoryConfig()->getVatEnable();
                    $footerMessage = $entity->getInventoryConfig()->getPrintFooterText();
                    if($footerMessage){
                        $printFooter = $footerMessage;
                    }else{
                        $printFooter = "Thanks For Visiting our shop";
                    }
                }
                $mobile = empty($entity->getHotline()) ? $entity->getMobile() : $entity->getHotline();
                $data = [
                    'setupId' => $entity->getId(),
                    'deviceId' => $device,
                    'uniqueCode' => $entity->getUniqueCode(),
                    'name' => $entity->getName(),
                    'mobile' => $mobile,
                    'email' => $entity->getEmail(),
                    'locationId' => $entity->getLocation()->getId(),
                    'address' => $address,
                    'locationName' => $printFooter,
                    'main_app' => $entity->getMainApp()->getId(),
                    'main_app_name' => $entity->getMainApp()->getSlug(),
                    'appsManual' => $entity->getMainApp()->getApplicationManual(),
                    'website' => $entity->getDomain(),
                    'vatRegNo' => $vatRegNo,
                    'vatPercentage' => $vatPercentage,
                    'vatEnable' => $vatEnable,
                ];
            }
        }
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($data));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;

    }

    public function hex6ToHex8($hex6) {
        return str_replace("#","0xFF",$hex6);
    }

    public function random_color_code() {
        $red = str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT);
        $green = str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT);
        $blue = str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT);
        return '#' . $red . $green . $blue;
    }

    public function stringNullChecker($var){
        if (is_null($var)) {
            return "";
        } else {
            return (string) $var;
        }
    }

    public function numberNullChecker($var){
        if (is_null($var)) {
            return 0;
        } else {
            return (float) $var;
        }
    }

    public function splashAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $formData = $this->getRequestData($request);
        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        $uniqueCode = $formData['uniqueCode'];
        $mobile = $formData['mobile'];
        $deviceId = $formData['deviceId'];
        $setup = [];
        $entity = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->findOneBy(['uniqueCode' => $uniqueCode,'mobile' => $mobile,'status'=>1]);
        if (empty($entity) and $request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else {

            $device = $this->em->getRepository(\App\Tool\Entity\AndroidDeviceSetup::class)->insert($entity, $deviceId);
            if ($device) {
                $setup = $this->em->getRepository(AppsApi::class)->getApiSetup($entity,$device);
            }
            $users = $this->em->getRepository(AppsApi::class)->getApiUsers($entity);
            $customers = $this->em->getRepository(AppsApi::class)->getApiCustomerOutstanding($entity);
            $methods = $this->em->getRepository(AppsApi::class)->getApiMethodTransaction($entity);
            $expenseCategories = $this->em->getRepository(AppsApi::class)->getApiExpenseCategory($entity->getId());
            $units = $this->em->getRepository(AppsApi::class)->getApiProductUnit();

            if($entity->getMainApp()->getSlug() == 'miss'){
                $vendors = $this->em->getRepository(AppsApi::class)->apiApiVendorOutstanding($entity);
                $stocks = $this->em->getRepository(AppsApi::class)->getApiStock($entity);
                $categories = $this->em->getRepository(AppsApi::class)->getApiParticular($entity,'category');
                $brands = $this->em->getRepository(AppsApi::class)->getApiParticular($entity,'brand');
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $stocks = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->getApiStock($entity);
                $categories = $this->em->getRepository(\App\Restaurant\Entity\Category::class)->getApiCategory($entity);
                $vendors = $this->em->getRepository(\App\Accounting\Entity\AccountVendor::class)->getApiVendor($entity);
                $brands = '';
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $stocks = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiStock($entity);
                $categories = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiCategory($entity);
                $vendors = $this->em->getRepository(\App\Inventory\Entity\Vendor::class)->getApiVendor($entity);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $stocks = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->getApiStock($entity);
                $categories = $this->em->getRepository(\App\Business\Entity\Category::class)->getApiCategory($entity);
                $vendors = $this->em->getRepository(\App\Accounting\Entity\AccountVendor::class)->getApiVendor($entity);
            }
           // $color_plate = $this->em->getRepository(AppsApi::class)->colourPlate('default');
        }
        $jsonData = [
            'brands'                => $brands,
            'categories'            => $categories,
            'customers'             => $customers,
            'expense_category'      => $expenseCategories,
            'setup'                 => $setup,
            'stocks'                => $stocks,
            'transaction_methods'   => $methods,
            'users'                 => $users,
            'units'                 => $units,
            'vendors'               => $vendors,
        ];
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($jsonData));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;
    }

    public function masterdataAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $setup = $this->em->getRepository(AppsApi::class)->getApiSetup($entity,'');
            $users = $this->em->getRepository(AppsApi::class)->getApiUsers($entity);
            $customers = $this->em->getRepository(AppsApi::class)->getApiCustomerOutstanding($entity);
            $vendors = $this->em->getRepository(AppsApi::class)->apiApiVendorOutstanding($entity);
            $methods = $this->em->getRepository(AppsApi::class)->getApiMethodTransaction($entity);
            $expenseCategories = $this->em->getRepository(AppsApi::class)->getApiExpenseCategory($entity->getId());
            $units = $this->em->getRepository(AppsApi::class)->getApiProductUnit();

            if($entity->getMainApp()->getSlug() == 'miss'){
                $vendors = $this->em->getRepository(AppsApi::class)->apiApiVendorOutstanding($entity);
                $categories = $this->em->getRepository(AppsApi::class)->getApiParticular($entity,'category');
                $brands = $this->em->getRepository(AppsApi::class)->getApiParticular($entity,'brand');
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $categories = $this->em->getRepository(\App\Restaurant\Entity\Category::class)->getApiCategory($entity);
                $vendors = $this->em->getRepository(\App\Accounting\Entity\AccountVendor::class)->getApiVendor($entity);
                $brands = '';
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $categories = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiCategory($entity);
                $vendors = $this->em->getRepository(\App\Inventory\Entity\Vendor::class)->getApiVendor($entity);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $categories = $this->em->getRepository(\App\Business\Entity\Category::class)->getApiCategory($entity);
                $vendors = $this->em->getRepository(\App\Accounting\Entity\AccountVendor::class)->getApiVendor($entity);
            }
        }
        $jsonData = [
            'brands'                => $brands,
            'categories'            => $categories,
            'customers'             => $customers,
            'expense_category'      => $expenseCategories,
            'setup'                 => $setup,
            'transaction_methods'   => $methods,
            'users'                 => $users,
            'units'                 => $units,
            'vendors'               => $vendors,
        ];
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($jsonData));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;
    }

    public function colorPlateAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $color = $this->getRequestData($request, true)['color_plate'];
        $color_plate = $this->em->getRepository(AppsApi::class)->colourPlate($color);
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($color_plate));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;
    }

    public function resizeFilter($pathToImage, $width = 400, $height = 400)
    {
        $path = '/' . Image::open(WEB_PATH.'/' . $pathToImage)->cropResize($width, $height, 'transparent', 'top', 'left')->guess();
        return "http://{$_SERVER['HTTP_HOST']}/{$pathToImage}";
    }

    public function dashboardAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $array = $this->getRequestData($request);
            $datetime = new DateTime("now");
            $user_id = (isset($array['user_id']) and $array['user_id']) ? $array['user_id']:'';
            if($user_id){
                $user = $this->em->getRepository(User::class)->find($array['user_id']);
                $data = [];
                if($user and in_array('ROLE_MANAGER',$user->getAppRoles())){
                    $data['userId'] = '';
                }elseif($user){
                    $data['userId'] = (isset($array['user_id']) and $array['user_id']) ? $array['user_id']:'';
                }else{
                    $data['userId'] = '';
                }
            }else{
                $data['userId'] = '';
            }
            $data['startDate'] = (isset($array['start_date']) and $array['start_date']) ? $array['start_date']:$datetime->format('Y-m-d');
            $data['endDate'] = (isset($array['end_date']) and $array['end_date']) ? $array['end_date']:$datetime->format('Y-m-d');
            $data['device'] = $deviceId;
            if($entity->getMainApp()->getSlug() == 'miss'){
                $purchaseCashOverview = $this->em->getRepository(\App\Medicine\Entity\MedicinePurchase::class)->androidDevicePurchaseOverview($entity,$data);
                $salesCashOverview = $this->em->getRepository(\App\Medicine\Entity\MedicineSales::class)->androidDeviceSalesOverview($entity,$data);
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $purchaseCashOverview = $this->em->getRepository(\App\Restaurant\Entity\Purchase::class)->androidDevicePurchaseOverview($entity,$data);
                $salesCashOverview = $this->em->getRepository(\App\Restaurant\Entity\Invoice::class)->androidDeviceSalesOverview($entity,$data);
            }
            $expenditureOverview = $this->em->getRepository(\App\Accounting\Entity\Expenditure::class)->androidDeviceExpenditureOverview($entity,$data);
            $transactionCashOverview = $this->em->getRepository(\App\Accounting\Entity\AccountCash::class)->apiTransactionCashOverview($entity,$data);

          //  $version = $this->em->getRepository(AppsApi::class)->find(1);
            $versionNo = 1;
            $data = [
                'globalOption'              => $entity->getId(),
                'expenditure'       => number_format($expenditureOverview,2) ,
                'sales'                => number_format($salesCashOverview['total'],2) ,
                'receive'              => number_format($salesCashOverview['salesReceive'],2) ,
                'due'                  => number_format($salesCashOverview['due'],2) ,
                'voucher'              => number_format($salesCashOverview['voucher'],2) ,
                'purchase'             => number_format($purchaseCashOverview['total'],2) ,
                'payment'              => number_format($purchaseCashOverview['payment'],2) ,
                'receive_amount'       => number_format($purchaseCashOverview['salesReceive'],2) ,
                'payment_amount'       => number_format(($purchaseCashOverview['payment']+$expenditureOverview),2) ,
                'balance_amount'       => number_format($purchaseCashOverview['salesReceive'] - ($purchaseCashOverview['payment']+$expenditureOverview),2) ,
                'transaction_overview' => $transactionCashOverview,
                'version'   => (int) $versionNo,
                'update_url'   => 'https://drive.google.com/drive/u/3/folders/1JxcvMRxtP1C_If9QSQ3L4VjMA15dM4pl',
            ];

            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function systemOverviewAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request);
            $transactionMethods = [1,2,3];
            $datetime = new DateTime("now");
            $user = $this->em->getRepository(User::class)->find($this->getRequestData($request, true)['user_id']);
            $dataIncome['startDate'] = (isset($data['start_date']) and $data['start_date']) ? $data['start_date']: $entity->getCreated()->format('Y-m-d');
            $dataIncome['endDate'] = (isset($data['end_date']) and $data['end_date']) ? $data['end_date']:$datetime->format('Y-m-d');
            $data['startDate'] = (isset($data['start_date']) and $data['start_date']) ? $data['start_date']: $entity->getCreated()->format('Y-m-d');
            $data['endDate'] = (isset($data['end_date']) and $data['end_date']) ? $data['end_date']:$datetime->format('Y-m-d');
            $income = $this->em->getRepository(\App\Accounting\Entity\AccountSales::class)->reportMedicineTotalIncome($user,$dataIncome);
            $transactionCashOverview = $this->em->getRepository(\App\Accounting\Entity\AccountCash::class)->cashOverview($user,$transactionMethods,$data);
            $currentStockPrice = $this->em->getRepository(\App\Medicine\Entity\MedicineStock::class)->reportCurrentStockPrice($user);
            $accountPurchase = $this->em->getRepository(\App\Accounting\Entity\AccountPurchase::class)->accountPurchaseOverview($user, $data);
            $accountSales = $this->em->getRepository(\App\Accounting\Entity\AccountSales::class)->salesOverview($user, $data);
            $current_stock = [
                'quantity'       => $currentStockPrice['quantity'] ,
                'salesPrice'     => number_format($currentStockPrice['salesPrice'],2) ,
                'purchasePrice'  => number_format($currentStockPrice['purchasePrice'],2) ,
                'profit'            => number_format(($currentStockPrice['salesPrice']-$currentStockPrice['purchasePrice']),2) ,
            ];
            $totalExpense = 0;
            foreach ($income['expenditures'] as $expense):
                $totalExpense = $totalExpense + $expense['amount'];
            endforeach;

            $incomeArr = [
                'sales'       => number_format($income['sales'],2) ,
                'purchase'       => number_format($income['purchase'],2) ,
                'expense'       => number_format($totalExpense,2) ,
                'profit'       => number_format(($income['sales'] - ($income['purchase']+$totalExpense)),2) ,
            ];
            $receivable = ($accountSales['totalAmount'] - $accountSales['receiveAmount']);
            $payable = ($accountPurchase['purchaseAmount'] - $accountPurchase['payment']);
            $purchaseArr = [
                'purchase'       => number_format($accountPurchase['purchaseAmount'],2) ,
                'amount'       => number_format($accountPurchase['payment'],2) ,
                'payable'       => number_format($payable,2) ,
            ];

            $salesArr = [
                'sales'       => number_format($accountSales['totalAmount'],2) ,
                'amount'       => number_format($accountSales['receiveAmount'],2) ,
                'receivable'       => number_format($receivable,2) ,
            ];

            $transaction = [
                'cash'       => number_format((($transactionCashOverview['openingBalance']+$transactionCashOverview['debit']) - $transactionCashOverview['credit']),2) ,
                'stock_price'       => number_format($currentStockPrice['purchasePrice'],2) ,
                'receivable'       => number_format($receivable,2) ,
                'payable'       => number_format(($accountPurchase['purchaseAmount'] - $accountPurchase['payment']),2) ,
                'capital'       => number_format(((($currentStockPrice['purchasePrice'] + $receivable + (($transactionCashOverview['openingBalance'] + $transactionCashOverview['debit']) - $transactionCashOverview['credit'])) - $payable)),2) ,
            ];

            $data = [
                'globalOption'              => $entity->getId(),
                'current_stock'             => $current_stock ,
                'income'                    => $incomeArr ,
                'purchase'                  => $purchaseArr ,
                'sales'                     => $salesArr ,
                'transaction'               => $transaction ,
            ];

            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function userSalesOverviewAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request);
            $datetime = new DateTime("now");
            $dataIncome['startDate'] = (isset($data['start_date']) and $data['start_date']) ? $data['start_date']: $entity->getCreated()->format('Y-m-d');
            $dataIncome['endDate'] = (isset($data['end_date']) and $data['end_date']) ? $data['end_date']:$datetime->format('Y-m-d');
            $data['startDate'] = (isset($data['start_date']) and $data['start_date']) ? $data['start_date']: $entity->getCreated()->format('Y-m-d');
            $data['endDate'] = (isset($data['end_date']) and $data['end_date']) ? $data['end_date']:$datetime->format('Y-m-d');
            $userSales = $this->em->getRepository(AccountSales::class)->UserSalesReceive($entity, $data);
            $data = [
                'globalOption'              => $entity->getId(),
                'user_sales'                => $userSales ,
            ];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function bankAccountBalanceAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else {
            $entity = $this->checkApiValidation($request);
            $method_id = ($this->getRequestData($request)['method_id'] ?? null);
            $entities = $this->em->getRepository(AccountCash::class)->apiAccountDetails($entity->getId(),$method_id);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function loginAction(Request $request)
    {

        $formData = $this->getRequestData($request);
        $mobile = $formData['mobile'];
        $data = [];
        if( $this->checkApiLoginValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else {
            $user = $this->em->getRepository(\App\User\Entity\User::class)->getAndroidOTP($mobile);
            if($user){
                $login = $this->em->getRepository(\App\User\Entity\User::class)->find($user);
                $dispatcher = $this->eventDispatcher;
                $dispatcher->dispatch(new PasswordChangeSmsEvent($login, $login->getAppPassword()), 'setting_tool.post.change_password');
                $data = ['status'=>'valid','otp' => $login->getAppPassword(),'apiSecret'=> $login->getGlobalOption()->getUniqueCode()];
            }else{
                $data = ['status'=>'in-valid','otp' => ''];
            }
        }
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($data));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;

    }

    public function storeBuildAction(Request $request)
    {

        $formData = $this->getRequestData($request);
        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        $deviceId = $formData['deviceId'];
        $mobile = $formData['mobile'];
        $entity = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->findOneBy(['mobile' => $mobile]);
        $userExist = $this->em->getRepository(\App\User\Entity\User::class)->checkExistingUser($mobile);
        if (empty($formData) and $request->headers->get('X-API-KEY') != $key and $request->headers->get('X-API-VALUE') != $value) {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }elseif (!empty($entity) and !empty($userExist)  and  $request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            $data = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->getSetupInformation($entity);
            $device = $this->em->getRepository(\App\Tool\Entity\AndroidDeviceSetup::class)->insert($entity,$deviceId);
            /* @var $entity GlobalOption */
            if($device) {
                $mobile = empty($entity->getHotline()) ? $entity->getMobile() : $entity->getHotline();$address = $entity->getMedicineConfig()->getAddress();
                $vatPercentage = $entity->getMedicineConfig()->getVatPercentage();
                $vatRegNo = $entity->getVatPercent();
                $vatEnable = $entity->isVatEnable();
                $footerMessage = $entity->getPrintMessage();
                if($footerMessage){
                    $printFooter = $footerMessage;
                }else{
                    $printFooter = "Thanks For Visiting our store";
                }
                $data = [
                    'setupId' => $entity->getId(),
                    'deviceId' => $device,
                    'uniqueCode' => $entity->getUniqueCode(),
                    'name' => $entity->getName(),
                    'mobile' => $mobile,
                    'email' => $entity->getEmail(),
                    'symbol' => $entity->getCurrency() ? $entity->getCurrency()->getSymbol() : '',
                    'country' => $entity->getCurrency() ? $entity->getCountry()->getName() : '',
                    'currency' => $entity->getCurrency() ? $entity->getCurrency()->getCurrency():'',
                    'address' => $entity->getAddress(),
                    'posPrint' => $printFooter,
                    'main_app' => $entity->getMainApp()->getId(),
                    'main_app_name' => $entity->getMainApp()->getSlug(),
                    'appsManual' => $entity->getMainApp()->getApplicationManual(),
                    'website' => $entity->getDomain(),
                    'vatRegNo' => $vatRegNo,
                    'vatPercentage' => $vatPercentage,
                    'vatEnable' => $vatEnable,
                ];
            }
        }elseif ($formData and $request->headers->get('X-API-KEY') == $key and $request->headers->get('X-API-VALUE') == $value) {
            $entity = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->insertSetupInformation($formData);
            $this->em->getRepository(\App\User\Entity\User::class)->androidUserCreate($entity,$formData);
            $device = $this->em->getRepository(\App\Tool\Entity\AndroidDeviceSetup::class)->insert($entity,$deviceId);
            if($device) {
                $mobile = empty($entity->getHotline()) ? $entity->getMobile() : $entity->getHotline();$address = $entity->getMedicineConfig()->getAddress();
                $vatPercentage = $entity->getMedicineConfig()->getVatPercentage();
                $vatRegNo = $entity->getVatPercent();
                $vatEnable = $entity->isVatEnable();
                $footerMessage = $entity->getPrintMessage();
                if($footerMessage){
                    $printFooter = $footerMessage;
                }else{
                    $printFooter = "Thanks For Visiting our store";
                }
                $data = [
                    'setupId' => $entity->getId(),
                    'deviceId' => $device,
                    'uniqueCode' => $entity->getUniqueCode(),
                    'name' => $entity->getName(),
                    'mobile' => $mobile,
                    'email' => $entity->getEmail(),
                    'symbol' => $entity->getCurrency() ? $entity->getCurrency()->getSymbol() : '',
                    'country' => $entity->getCurrency() ? $entity->getCountry()->getName() : '',
                    'currency' => $entity->getCurrency() ? $entity->getCurrency()->getCurrency():'',
                    'address' => $entity->getAddress(),
                    'posPrint' => $printFooter,
                    'main_app' => $entity->getMainApp()->getId(),
                    'main_app_name' => $entity->getMainApp()->getSlug(),
                    'appsManual' => $entity->getMainApp()->getApplicationManual(),
                    'website' => $entity->getDomain(),
                    'vatRegNo' => $vatRegNo,
                    'vatPercentage' => $vatPercentage,
                    'vatEnable' => $vatEnable,
                ];
            }
        }else{
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($data));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;

    }

    public function multiUserAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $formData = $this->getRequestData($request);
            $entity = $this->checkApiValidation($request);
            $setup = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->updateSetupInformation($entity,$formData);
             $data = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->getSetupInformation($setup);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function createUserAction(Request $request)
    {

        $formData = $this->getRequestData($request);
        $username = $formData['username'];
        $userExist = $this->em->getRepository(\App\User\Entity\User::class)->checkExistingUser($username);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }elseif(empty($userExist)){

            $entity = $this->checkApiValidation($request);
            $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->updateSetupInformation($entity,$formData);
            $userId = $this->em->getRepository(\App\User\Entity\User::class)->androidUserCreate($entity,$formData);
            $user = $this->em->getRepository(\App\User\Entity\User::class)->find($userId);
            $data = [
                'username' => $user->getUsername(),
                'name' => $user->getName(),
                'status' => 'success'
            ];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }else{
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }
    }

    public function systemUsersAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\User\Entity\User::class)->getUsers($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function checkDuplicateUserAction(Request $request)
    {
        $username = ($this->getRequestData($request)['username'] ?? null);
        $user = $this->em->getRepository(\App\User\Entity\User::class)
            ->checkExistingUser($username);
        if ($user == false) {
            $data = [
                'status' => 'valid'
            ];
        }else {
            $data = [
                'status' => 'invalid'
            ];
        }
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($data));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;


    }



     public function editUserAction(Request $request)
    {
        $username = ($this->getRequestData($request)['user_id'] ?? null);
        $user = $this->em->getRepository(\App\User\Entity\User::class)
            ->findOneBy(['id' => $username]);
        $data = [
            'user_id' => $username,
            'username' => $user->getUsername(),
            'name' => $user->getName(),
            'role' => $user->getAndroidRole()
        ];
        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode($data));
        $response->setStatusCode(Response::HTTP_OK);
        return $response;
    }

    public function updateUserAction(Request $request)
    {

        $formData = $this->getRequestData($request);
        $username = $formData['user_id'];
        $userExist = $this->em->getRepository(\App\User\Entity\User::class)->find($username);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }elseif($userExist){

            $this->em->getRepository(\App\User\Entity\User::class)->androidUserUpdate($userExist,$formData);
            $data = ['status' => 'success'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;

        }else{

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }
    }

    public function medicineGlobalAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request, true);
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicineBrand::class)->getApiDims($data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function stockItemAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            if($entity->getMainApp()->getSlug() == 'miss'){
                $stocks = $this->em->getRepository(AppsApi::class)->getApiStock($entity);
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $stocks = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->getApiStock($entity);
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $stocks = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiStock($entity);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $stocks = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->getApiStock($entity);
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($stocks));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function purchaseShortListAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicinePrepurchaseItem::class)->getApiPurchaseShortListSearch($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function medicineNameAction(Request $request)
    {
        $process = $this->getRequestData($request, true)['process'] ?? '';
        $keyword = $this->getRequestData($request, true)['keyword'] ?? '';
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            if($process == 'brand' and !empty($keyword)){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineBrand::class)->getApiMedicine($keyword);
            }elseif($process == 'generic' and !empty($keyword)){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineBrand::class)->getApiMedicineGeneric($keyword);
            }elseif($process == 'strength'){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineBrand::class)->getApiMedicineStrength($keyword);
            }elseif($process == 'form'){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineBrand::class)->getApiMedicineForm($keyword);
            }elseif($process == 'manufacture' and !empty($keyword)){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineBrand::class)->getApiMedicineManufacture($keyword);
            }else{
                return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
            }

            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function unitAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $data = $this->em->getRepository(\App\Tool\Entity\ProductUnit::class)->getApiUnit();
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function categoryAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicineParticularType::class)->getApiCategory($entity);

            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function createStockAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $stock = $this->em->getRepository(AppsApi::class)->apiInsertStock($entity,$data);
            $data = $this->em->getRepository(AppsApi::class)->getApiSingleStock($entity,$stock->getId());
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function editStockAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{

            /* @var $entity GlobalOption */
            $id = $this->getRequestData($request, true)['id'] ?? '';
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(AppsApi::class)->getStockEdit($entity,$id);

            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function deleteStockAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{

            /* @var $entity GlobalOption */
            $em = $this->em;
            $stockId = $this->getRequestData($request, true)['id'] ?? '';
            $entity = $this->em->getRepository(MedicineStock::class)->find($stockId);
            if(empty($entity)) {
                $status = 'failed';
            }
            try {
                $em->remove($entity);
                $em->flush();
                $status = 'success';

            } catch (ForeignKeyConstraintViolationException) {
                $entity->setStatus(false);
                $entity->setIsDelete(true);
                $em->persist($entity);
                $em->flush();
                $status = 'warning';
            }catch (\TypeError | Exception) {
                $status = 'invalid';
            }
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function updateStockAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            $entity = $this->checkApiValidation($request);
            $stockId = $this->getRequestData($request, true)['id'] ?? '';
            $array = $this->em->getRepository(AppsApi::class)->apiUpdateStock($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($array));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function insertAndroidStockMeasurementAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            $stockId = $this->getRequestData($request, true)['stockId'] ?? '';
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $this->em->getRepository('MedicineBundle:MedicineMeasurement')->insertAndroidStockMeasurement($stockId,$data);
            $data = $this->em->getRepository('MedicineBundle:MedicineMeasurement')->getApiMeasurement($stockId);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function deleteAndroidStockMeasurementAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $em = $this->em;
            $id = $this->getRequestData($request, true)['id'] ?? '';
            $entity = $em->getRepository('MedicineBundle:MedicineMeasurement')->find($id);
            if (!$entity) {
                throw $this->createNotFoundException('Unable to find MedicineStock entity.');
            }
            $em->remove($entity);
            $em->flush();
            $stockId = $this->getRequestData($request, true)['stockId'] ?? '';
            $data = $this->em->getRepository('MedicineBundle:MedicineMeasurement')->getApiMeasurement($stockId);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function insertPurchaseShortItemAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            $stockId = $this->getRequestData($request, true)['stockId'] ?? '';
            /* @var $entity GlobalOption */
            $id = $this->em->getRepository(\App\Medicine\Entity\MedicinePrepurchaseItem::class)->insertApiPurchaseShortList($stockId);
            $data = ['id' => $id];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function deletePurchaseShortItemAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        $em = $this->em;
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $stockId = $this->getRequestData($request, true)['id'] ?? '';
            $entity = $this->em->getRepository(\App\Medicine\Entity\MedicinePrepurchaseItem::class)->find($stockId);
            $em->remove($entity);
            $em->flush();
            $data = ['status' => 'success'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function insertGlobalToLocalAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $option = $this->checkApiValidation($request);
            $stockId = $this->getRequestData($request, true)['medicineId'] ?? '';
            /* @var $entity GlobalOption */
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicineStock::class)->insertApiGlobalToLocal($option,$stockId);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function transactionMethodAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $result = $this->em->getRepository(\App\Tool\Entity\TransactionMethod::class)->findAll();
            $data = [];

            /* @var $row TransactionMethod */

            foreach($result as $key => $row) {
                $data[$key]['item_id']              = (int) $row->getId();
                $data[$key]['name']                 = $row->getName();
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function paymentCardAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $result = $this->em->getRepository(\App\Tool\Entity\PaymentCard::class)->findAll();
            $data = [];

            /* @var $row TransactionMethod */

            foreach($result as $key => $row) {
                $data[$key]['item_id']              = (int) $row->getId();
                $data[$key]['name']                 = $row->getName();
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiBankAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(\App\Accounting\Entity\AccountBank::class)->findBy(['globalOption'=>$entity]);

            $data = [];

            /* @var $row AccountBank */

            if($result){
                foreach($result as $key => $row) {
                    $data[$key]['global_id']            = (int) $entity->getId();
                    $data[$key]['item_id']              = (int) $row->getId();
                    $data[$key]['name']                 = $row->getName();
                    $data[$key]['service_charge']       = $row->getServiceCharge();
                }
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiMobileAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(\App\Accounting\Entity\AccountMobileBank::class)->findBy(['globalOption'=>$entity]);
            $data = [];

            /* @var $row AccountMobileBank */

            if($result) {
                foreach ($result as $key => $row) {
                    $data[$key]['global_id'] = (int)$entity->getId();
                    $data[$key]['item_id'] = (int)$row->getId();
                    $data[$key]['name'] = $row->getName();
                    $data[$key]['service_charge'] = $row->getServiceCharge();
                }
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function expenditureCategoryAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Accounting\Entity\ExpenseCategory::class)->getApiCategory($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function templateCustomizationAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);

            /* @var $template TemplateCustomize */

            $baseurl = "";
            $template = $entity->getTemplateCustomize();
            if($template->getAndroidLogo()){
                $dir = $template->getUploadDir();
                $baseurl = $request->getScheme() . '://' . $request->getHttpHost() . $request->getBasePath().'/'.$dir.'/'.$template->getAndroidLogo();
            }

            $data = [
                'globalOption'                      => $entity->getId(),
                'androidLogo'                       => $baseurl,
                'androidHeaderBg'                   => $template->getAndroidHeaderBg() ,
                'androidMenuBg'                     => $template->getAndroidMenuBg() ,
                'androidMenuBgHover'                => $template->getAndroidMenuBgHover() ,
                'androidAnchorColor'                => $template->getAndroidAnchorColor() ,
                'androidAnchorHoverColor'           => $template->getAndroidAnchorHoverColor() ,
           ];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }



    public function apiPingAction(Request $request){

        $data = $this->getRequestData($request);
        $ipAddress = $_SERVER['REMOTE_ADDR'];

        $response = new Response();
        $response->headers->set('Content-Type', 'application/json');
        $response->setContent(json_encode(['message'=>$data['message'], 'ipAddress'=>$ipAddress]));
        $response->setStatusCode(Response::HTTP_OK);

        return $response;
    }

    public function apiResponseAction(Request $request, $data)
    {

    }

    public function apiSalesAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);


        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');

           // $data = array('mode' => "online/offline",'itemCount'=> 1,'itemCount'=> 1,'subItem'=> $jsonInputItem,'subItemCount'=> 4);

            $this->em->getRepository(AppsApi::class)->insertFlutterSalesProcess($entity,$deviceId,'sales',$data);

            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=> "success" , 'ipAddress' => $ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiInvoiceTokenAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $data = $this->em->getRepository(\App\Business\Entity\BusinessInvoice::class)->insertApiInvoiceToken($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode("success"));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function stockDeleteAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            $entity = $this->checkApiValidation($request);
            $stockId = $this->getRequestData($request, true)['id'] ?? '';
            if($entity->getMainApp()->getSlug() == 'miss'){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineStock::class)->getApiStockDelete($entity,$stockId);
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $data = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->getApiStockDelete($entity,$stockId);
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $data = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiStockDelete($entity,$stockId);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $data = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->getApiStockDelete($entity,$stockId);
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function stockUpdateAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            $entity = $this->checkApiValidation($request);
            $stockId = $this->getRequestData($request, true)['id'] ?? '';
            $this->em->getRepository(\App\Medicine\Entity\MedicineStock::class)->updateAndroidStock($data);
            if($entity->getMainApp()->getSlug() == 'miss'){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineStock::class)->getApiStock($entity);
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $data = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->getApiStock($entity);
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $data = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiStock($entity);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $data = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->getApiStock($entity);
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    /* Sales manage */


    public function apiOrderProcessAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request);
            $status = $this->em->getRepository(AppsApi::class)->insertFlutterOrderProcess($entity,$deviceId,$data);
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=> $status, 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiSyncListAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request);
            $entities = $this->em->getRepository(AppsApi::class)->apiSyncList($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiSyncProcessAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request);
            $processId = $data['id'];
            $status = $this->em->getRepository(AppsApi::class)->apiSyncProcess($processId);
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status'=> $status, 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiCreateSalesAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');

            $jsonInput = '[
                {
                "invoiceId":"051900113","subTotal":"1200","discount":"200","discountType":"Flat","discountCalculation":"10","total":"1000","receive":"800","due":"200","vendorId":"223","created":"","createdBy":"","invoiceMode":"","process":""
                }
            ]';

            $jsonInputItem = '[
             {"purchaseId":"051900113","stockId":"10717","purchasePrice":"25","quantity":"2","subTotal":"50","measurement_id":1,"unit":"Pcs"}
            ]';

            $data = $this->getRequestData($request);

            $status = $this->em->getRepository(AppsApi::class)->insertFlutterSalesProcess($entity,$deviceId,'sales',$data);
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=> $status, 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiOnlineSalesAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request, true);
            $entities = $this->em->getRepository(AppsApi::class)->apiInventorySales($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function apiOnlineSalesReturnAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request, true);
            $entities = $this->em->getRepository(AppsApi::class)->apiInventorySalesReturn($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function apiOnlineSalesDetailsAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $salesId = $this->getRequestData($request, true)['id'];
            $entities = $this->em->getRepository(AppsApi::class)->apiSalesInvoiceDetails($entity,$salesId);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function apiOnlineSalesDeleteAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $em = $this->em;
            $this->checkApiValidation($request);
            $salesId = $this->getRequestData($request, true)['id'];
            $entity = $this->em->getRepository(\App\Medicine\Entity\MedicineSales::class)->find($salesId);
            if(empty($entity)) {
                $status = 'failed';
            }elseif($entity){
                $em->remove($entity);
                $em->flush();
                $status = 'success';
            }else{
                $status = 'failed';
            }
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=>$status, 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function customerInvoiceAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $invoice = ($this->getRequestData($request)['invoice'] ?? null);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            if($entity->getMainApp()->getSlug() == 'miss'){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineSales::class)->getApiSalesInvoice($entity,$invoice);
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $data = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->getApiSalesInvoice($entity,$invoice);
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $data = $this->em->getRepository(\App\Inventory\Entity\Item::class)->getApiSalesInvoice($entity,$invoice);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $data = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->getApiSalesInvoice($entity,$invoice);
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function salesInvoiceMessageAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            if($entity->getMainApp()->getSlug() == 'miss'){
                $data = $this->em->getRepository(\App\Medicine\Entity\MedicineParticular::class)->apiInvoiceMessage($entity);
            }elseif($entity->getMainApp()->getSlug() == 'restaurant'){
                $data = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->apiInvoiceMessage($entity);
            }elseif($entity->getMainApp()->getSlug() == 'inventory'){
                $data = $this->em->getRepository(\App\Inventory\Entity\Item::class)->apiInvoiceMessage($entity);
            }elseif($entity->getMainApp()->getSlug() == 'business'){
                $data = $this->em->getRepository(\App\Business\Entity\BusinessParticular::class)->apiInvoiceMessage($entity);
            }
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }



    /* Customer manage */

    public function salesReceiveAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $data = $this->getRequestData($request);
            /* @var $option GlobalOption */
            $option = $this->checkApiValidation($request);
            $status = $this->em->getRepository(AppsApi::class)->apiInsertSalesReceive($option,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status'=> $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }


    public function apiAccountingSalesDeleteAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $id = $this->getRequestData($request, true)['id'];
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiDeleteSales($id);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status'=> $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiAccountingSalesApproveAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiApproveAccountSales($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status'=> $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function accountSalesAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $formArray = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(AppsApi::class)->apiAccountSales($entity,$formArray);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($result));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function customerOutstandingAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $data = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $entities = $this->em->getRepository(\App\Accounting\Entity\AccountSales::class)->customerSummary($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function customerLedgerAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $formArray = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(AppsApi::class)->apiAccountSales($entity,$formArray);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($result));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function customerAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $data = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(AppsApi::class)->getApiCustomerOutstanding($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function customerSalesAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $formArray = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(AppsApi::class)->apiAccountSales($entity,$formArray);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($result));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function createCustomerAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $form = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\DomainUser\Entity\Customer::class)->apiCreateCustomer($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function editCustomerAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $data = $this->em->getRepository(\App\DomainUser\Entity\Customer::class)->apiUpdateCustomer($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function updateCustomerAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $data = $this->em->getRepository(\App\DomainUser\Entity\Customer::class)->apiUpdateCustomer($form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    /* Manage Vendor */


    public function apiCreatePurchaseAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request);
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->insertFlutterPurchaseProcess($entity,$deviceId,'purchase',$data);
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=> $status, 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiOnlinePurchaseAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $data = $this->getRequestData($request, true);
            $entities = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiInventoryPurchase($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function apiOnlinePurchaseDetailsAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $deviceId = $request->headers->get('X-DEVICE-ID');
            $salesId = $this->getRequestData($request, true)['id'];
            $entities = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiPurchaseInvoiceDetails($entity,$salesId);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function apiOnlinePurchaseDeleteAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $em = $this->em;
            $this->checkApiValidation($request);
            $salesId = $this->getRequestData($request, true)['id'];
            $entity = $this->em->getRepository(\App\Medicine\Entity\MedicinePurchase::class)->find($salesId);
            if(empty($entity)) {
                $status = 'failed';
            }elseif($entity){
                $em->remove($entity);
                $em->flush();
                $status = 'success';
            }else{
                $status = 'failed';
            }
            $ipAddress = $_SERVER['REMOTE_ADDR'];
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=>$status, 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function purchasePaymentAction(Request $request)
    {

        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request);
            /* @var $option GlobalOption */
            $option = $this->checkApiValidation($request);
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiInsertPurchasePayment($option,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiAccountingPurchaseDeleteAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $id = $this->getRequestData($request, true)['id'];
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiDeleteAccountPurchase($id);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiAccountingPurchaseApproveAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiApproveAccountPurchase($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function vendorPurchaseAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $formArray = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(AppsApi::class)->apiAccountPurchase($entity,$formArray);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($result));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function vendorOutstandingAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $data = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $entities = $this->em->getRepository(\App\Accounting\Entity\AccountPurchase::class)->apiVendorMedicineOutstanding($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function vendorLedgerAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $formArray = $this->getRequestData($request, true);
            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $result = $this->em->getRepository(AppsApi::class)->apiAccountPurchase($entity,$formArray);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($result));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function vendorAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{

            /* @var $entity GlobalOption */
            $keyword = $this->getRequestData($request, true)['keyword'] ?? '';
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicineVendor::class)->getApiVendor($entity,$keyword);

            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function createVendorAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $form = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicineVendor::class)->apiCreateVendor($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function editVendorAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $data = $this->em->getRepository(\App\Medicine\Entity\MedicineVendor::class)->apiGetVendor($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function updateVendorAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $data = $this->em->getRepository(MedicineVendor::class)->apiUpdateVendor($form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    /* Manage Expenditure */

    public function apiExpenseBatchAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $deviceId = $request->headers->get('X-DEVICE-ID');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $this->em->getRepository(\App\Accounting\Entity\ExpenseAndroidProcess::class)->insertAndroidProcess($entity,$ipAddress,$deviceId,'expenditure',$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['message'=>"success", 'ipAddress'=>$ipAddress]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiExpenseAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $deviceId = $request->headers->get('X-DEVICE-ID');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $data = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $entities = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiExpense($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;

        }

    }

    public function apiExpenseCreateAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $deviceId = $request->headers->get('X-DEVICE-ID');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $status =$this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiInsertExpense($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiExpenseDeleteAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $id = $this->getRequestData($request, true)['id'];
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiDeleteExpense($entity,$id);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status'=>$status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiExpenseApproveAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */
            $entity = $this->checkApiValidation($request);
            $form = $this->getRequestData($request, true);
            $status = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiApproveExpense($entity,$form);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function apiExpenseCategoryAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $deviceId = $request->headers->get('X-DEVICE-ID');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $data = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $entities = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiExpenseCategory($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;

        }

    }

    public function apiExpenseHeadAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $deviceId = $request->headers->get('X-DEVICE-ID');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $data = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $entities = $this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiExpenseHead($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($entities));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;

        }

    }

    public function discountCouponAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Restaurant\Entity\Coupon::class)->getApiDiscountCoupon($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function validCouponAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            $data = $this->getRequestData($request, true);
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Restaurant\Entity\Coupon::class)->getValidCouponCode($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }

    public function tableAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $data = $this->em->getRepository(\App\Restaurant\Entity\Particular::class)->getApiRestaurantToken($entity);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($data));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }
    }


    public function userRegisterAction(Request $request)
    {
        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $user_name = strtolower($data['user_name']);
            $name = ucfirst($data['name']);
            $emailApp = $user_name.'@gmail.com';
            $email = (isset($data['email']) and $data['email']) ? $data['email'] : $emailApp;
            $password = (isset($data['password']) and $data['password']) ? $data['password'] :'@123456';
            $address = (isset($data['address']) and $data['address']) ? $data['address'] :'';
            $mobile = (isset($data['mobile']) and $data['mobile']) ? $data['mobile'] :'';
            $userRole = (isset($data['user_role']) and $data['user_role']) ? $data['user_role'] :'';
            $em = $this->em;
            $mobile = $this->toolManager->specialExpClean($mobile);
            $user = $em->getRepository(\App\User\Entity\User::class)->findOneBy(['username'=> $user_name,'userGroup'=> 'user','enabled'=> 1]);

            /* @var $user User */

            if(empty($user)){
                $user = new User();
                $a = $password;
                $user->setGlobalOption($entity);
                $user->setPlainPassword($a);
                $user->setAppPassword($a);
                $user->setEnabled(true);
                $user->setUsername($user_name);
                if(empty($data['email'])){
                    $user->setEmail($user_name.'@gmail.com');
                }else{
                    $user->setEmail($email);
                }
                $user->setRoles(['ROLE_USER']);
                if($userRole == 'Admin'){
                    $user->setAppRoles(["ROLE_MANAGER,ROLE_SETTING,ROLE_PURCHASE,ROLE_SALES,ROLE_EXPENSE,ROLE_STOCK,ROLE_ACCOUNT_RECEIVE,ROLE_ACCOUNT_PAYMENT"]);
                }elseif($userRole == 'Manager'){
                    $user->setAppRoles(["ROLE_MANAGER,ROLE_PURCHASE,ROLE_SALES,ROLE_EXPENSE,ROLE_STOCK,ROLE_ACCOUNT_RECEIVE,ROLE_ACCOUNT_PAYMENT"]);
                }else{
                    $user->setAppRoles(["ROLE_PURCHASE,ROLE_SALES,ROLE_STOCK,ROLE_ACCOUNT_RECEIVE,ROLE_ACCOUNT_PAYMENT"]);
                }
                $entity->setRoles(['ROLE_MEDICINE,ROLE_MEDICINE_SALES']);
                $entity->setDomainOwner(2);
                $user->setUserGroup('user');
                $user->setEnabled(1);
                $em->persist($user);
                $em->flush();

                $profile = new Profile();
                $profile->setUser($user);
                $profile->setName($name);
                $profile->setMobile($mobile);
                $profile->setAddress($address);
                $em->persist($profile);
                $em->flush();
            }
            $entity = $this->em->getRepository(User::class)->find($user->getId());
            $returnData['user_id'] = (int) $entity->getId();
            $returnData['user_name'] = $entity->getUsername();
            $returnData['email'] = $entity->getEmail();
            $returnData['full_name'] = ($entity->getProfile()) ? $entity->getProfile()->getName():'';
            $returnData['password'] = $entity->getAppPassword();
            $returnData['roles'] = $user->getAppRoles();
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($returnData));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function createMasterDataAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $name = (isset($data['name']) and $data['name']) ? $data['name'] : '';
            $mode = (isset($data['mode']) and $data['mode']) ? $data['mode'] : '';
            $em = $this->em;

            $config = $entity->getMedicineConfig();

            $type = $em->getRepository(MedicineParticularType::class)->findOneBy(['slug' => $mode]);
            $user = $em->getRepository(MedicineParticular::class)->findOneBy(['medicineConfig'=> $config,'particularType'=> $type,'name'=> $name]);

            /* @var $user MedicineParticular */

            if(empty($user)){
                $user = new MedicineParticular();
                $user->setMedicineConfig($config);
                $user->setParticularType($type);
                $user->setName($name);
                $em->persist($user);
                $em->flush();
            }

            $entity = $this->em->getRepository(MedicineParticular::class)->find($user->getId());
            if($entity->getParticularType()->getSlug() == 'category'){
                $returnData['category_id'] = (int) $entity->getId();
            }else{
                $returnData['brand_id'] = (int) $entity->getId();
            }
            $returnData['name'] = $entity->getName();
            $returnData['slug'] = $entity->getSlug();
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($returnData));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function updateMasterDataAction(Request $request)
    {

        if( $this->checkApiValidation($request) == 'invalid') {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{
            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $id = (isset($data['id']) and $data['id']) ? $data['id'] : '';
            $name = (isset($data['name']) and $data['name']) ? $data['name'] : '';
            $em = $this->em;
            $user = $em->getRepository(MedicineParticular::class)->find($id);
            /* @var $user MedicineParticular */
            if($user){
                $user->setName($name);
                $em->persist($user);
                $em->flush();
            }
            $entity = $this->em->getRepository(MedicineParticular::class)->find($user->getId());
            if($entity->getParticularType()->getSlug() == 'category'){
                $returnData['category_id'] = (int) $entity->getId();
            }else{
                $returnData['brand_id'] = (int) $entity->getId();
            }
            $returnData['name'] = $entity->getName();
            $returnData['slug'] = $entity->getSlug();
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($returnData));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }


    /* Manage Expenditure */

    public function apiLogsAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $deviceId = $request->headers->get('X-DEVICE-ID');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        if( $this->checkApiValidation($request) == 'invalid') {

            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);

        }else{

            /* @var $entity GlobalOption */

            $entity = $this->checkApiValidation($request);
            $data = $this->getRequestData($request);
            $status =$this->em->getRepository(\App\Report\Entity\AppsApi::class)->apiInsertLogs($entity,$data);
            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode(['status' => $status]));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }

    public function shopSetupAction(Request $request)
    {
        set_time_limit(0);
        ignore_user_abort(true);
        $key =  $this->getParameter('x-api-key');
        $value =  $this->getParameter('x-api-value');
        if ($request->headers->get('X-API-KEY') != $key and $request->headers->get('X-API-VALUE') != $value) {
            return new Response('Unauthorized access.', Response::HTTP_UNAUTHORIZED);
        }else{

            $data = $this->getRequestData($request);
            $mobile = $data['mobile'];
            $username = $data['user_name'];
            $em = $this->em;
            $mobile = $this->toolManager->specialExpClean($mobile);
            $exist = $this->em->getRepository(\App\User\Entity\User::class)->checkExistingUser($mobile);
            $user = $this->em->getRepository(\App\User\Entity\User::class)->checkExistingUser($username);
            $option = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->findOneBy(['mobile' => $mobile]);
         //   $this->em->getRepository(MedicineConfig::class)->GenerateStock($option);
            if(empty($exist)and empty($user) and empty($option)){

                /** @var $user User */
                $user = $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->appGlobalOption($mobile,$data);
                /* @var $globalOption GlobalOption */
                $globalOption = $user->getGlobalOption();

                $this->toolManager->createDirectory($globalOption->getId());
                $this->em->getRepository(\App\Tool\Entity\GlobalOption::class)->initialSetup($globalOption);
                $entity = new User();
                $entity->setPlainPassword("*148148#");
                $entity->setAppPassword('@123456');
                $entity->setGlobalOption($globalOption);
                $entity->setEnabled(true);
                $entity->setDomainOwner(true);
                $entity->setUsername($mobile);
                $entity->setEmail($mobile.'@gmail.com');
                $entity->setRoles(['ROLE_DOMAIN']);
                $em = $this->em;
                $em->persist($entity);
                $em->flush();
                if($globalOption->isStock() == 1 and $globalOption->getMainApp()->getSlug() == 'miss'){
                    $this->em->getRepository(MedicineConfig::class)->GenerateStock($globalOption);
                }elseif($globalOption->isStock() == 1 and $globalOption->getMainApp()->getSlug() == 'restaurant'){
                    //$this->em->getRepository(MedicineConfig::class)->GenerateStock($globalOption);
                }elseif($globalOption->isStock() == 1 and $globalOption->getMainApp()->getSlug() == 'invoice'){
                    //$this->em->getRepository(MedicineConfig::class)->GenerateStock($globalOption);
                }
                $returnData['name'] = $globalOption->getName();
                $returnData['license_no'] = (string) $globalOption->getMobile();
                $returnData['active_key'] = (string) $globalOption->getUniqueCode();
                $returnData['status'] = 'success';
                $returnData['message'] = 'Your store create has been successfully';
            }else{
                $returnData['name'] = '';
                $returnData['license_no'] = '';
                $returnData['active_key'] = '';
                $returnData['status'] = 'failed';
                $returnData['message'] = 'Your mobile,username,email is not valid.';

            }

         //   $dispatcher = $this->eventDispatcher;
         //   $dispatcher->dispatch(new UserSignup($user), 'setting_tool.post.user_signup_msg');


            $response = new Response();
            $response->headers->set('Content-Type', 'application/json');
            $response->setContent(json_encode($returnData));
            $response->setStatusCode(Response::HTTP_OK);
            return $response;
        }

    }


}
