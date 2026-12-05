<?php

namespace App\Hospital\Entity;

use App\Hospital\Repository\InvoiceParticularRepository;
use DateTime;
use App\User\Entity\User;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * InvoiceParticular
 */
#[ORM\Table(name: 'hms_invoice_particular')]
#[ORM\Index(name: 'IDX_HIP_INVOICE_PARTICULAR', columns: ['hmsInvoice_id', 'particular_id'])]
#[ORM\Entity(repositoryClass: InvoiceParticularRepository::class)]
class InvoiceParticular
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;


    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: Invoice::class, inversedBy: 'invoiceParticulars')]
    private $hmsInvoice;

    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: InvoicePathologicalGroup::class, inversedBy: 'invoiceParticulars')]
    private $invoicePathologicalGroup;

     #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: AdmissionPatientParticular::class, inversedBy: 'invoiceParticular')]
    private $admissionPatientParticular;


    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: Particular::class, inversedBy: 'invoiceParticular')]
    private $particular;


    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: Particular::class, inversedBy: 'invoiceParticularDoctor')]
    private $assignDoctor;

    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: Particular::class)]
    private $assignLabuser;

    #[ORM\OneToMany(targetEntity: InvoicePathologicalReport::class, mappedBy: 'invoiceParticular', cascade: ['remove'])]
    private $invoicePathologicalReports;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private  $particularDeliveredBy;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private  $particularPreparedBy;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private  $sampleCollectedBy;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'quantity', type: 'smallint')]
    private $quantity = 1;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'code', type: 'integer', nullable: true)]
    private $code;

    /**
     * @var string
     */
    #[ORM\Column(name: 'reportCode', type: 'string', length: 255, nullable: true)]
    private $reportCode;


    /**
     * @var float
     */
    #[ORM\Column(name: 'salesPrice', type: 'float', nullable: true)]
    private $salesPrice;

    /**
     * @var float
     */
    #[ORM\Column(name: 'discountPrice', type: 'float', nullable: true)]
    private $discountPrice = 0;

    /**
     * @var float
     */
    #[ORM\Column(name: 'commission', type: 'float', nullable: true)]
    private $commission;

    /**
     * @var string
     */
    #[ORM\Column(name: 'estimatePrice', type: 'decimal', precision: 10, scale: 0, nullable: true)]
    private $estimatePrice;


    /**
     * @var boolean
     */
    #[ORM\Column(name: 'customPrice', type: 'boolean')]
    private $customPrice = false;


    /**
     * @var float
     */
    #[ORM\Column(name: 'subTotal', type: 'float', nullable: true)]
    private $subTotal;

    /**
     * @var string
     */
    #[ORM\Column(name: 'process', type: 'string', length: 30, nullable: true)]
    private $process ='In-progress';

    /**
     * @var string
     */
    #[ORM\Column(name: 'comment', type: 'text', nullable: true)]
    private $comment;


     /**
     * @var string
     */
    #[ORM\Column(name: 'reportContent', type: 'text', nullable: true)]
    private $reportContent;


    /**
     * @var DateTime
     */
    #[ORM\Column(name: 'collectionDate', type: 'datetime', nullable: true)]
    private $collectionDate;


     /**
      * @var DateTime
      */
     #[Gedmo\Timestampable(on: 'create')]
     #[ORM\Column(name: 'created', type: 'datetime')]
    private $created;

    /**
     * @var DateTime
     */
    #[Gedmo\Timestampable(on: 'update')]
    #[ORM\Column(name: 'updated', type: 'datetime')]
    private $updated;

	#[ORM\Column(type: 'string', length: 255, nullable: true)]
    protected $path;

	#[Assert\File(maxSize: 8388608)]
    protected $file;

	/**
     * Get id
     *
     * @return integer
     */
    public function getId()
    {
        return $this->id;
    }
    /**
     * @return Particular
     */
    public function getParticular()
    {
        return $this->particular;
    }

    /**
     * @param Particular $particular
     */
    public function setParticular($particular)
    {
        $this->particular = $particular;
    }

    /**
     * @return int
     */
    public function getQuantity()
    {
        return $this->quantity;
    }

    /**
     * @param int $quantity
     */
    public function setQuantity($quantity)
    {
        $this->quantity = $quantity;
    }

    /**
     * @return float
     */
    public function getSalesPrice()
    {
        return $this->salesPrice;
    }

    /**
     * @param float $salesPrice
     */
    public function setSalesPrice($salesPrice)
    {
        $this->salesPrice = $salesPrice;
    }

    /**
     * @return string
     */
    public function getEstimatePrice()
    {
        return $this->estimatePrice;
    }

    /**
     * @param string $estimatePrice
     */
    public function setEstimatePrice($estimatePrice)
    {
        $this->estimatePrice = $estimatePrice;
    }

    /**
     * @return bool
     */
    public function isCustomPrice()
    {
        return $this->customPrice;
    }

    /**
     * @param bool $customPrice
     */
    public function setCustomPrice($customPrice)
    {
        $this->customPrice = $customPrice;
    }

    /**
     * @return float
     */
    public function getSubTotal()
    {
        return $this->subTotal;
    }

    /**
     * @param float $subTotal
     */
    public function setSubTotal($subTotal)
    {
        $this->subTotal = $subTotal;
    }

    /**
     * @return User
     */
    public function getParticularPreparedBy()
    {
        return $this->particularPreparedBy;
    }

    /**
     * @param User $particularPreparedBy
     */
    public function setParticularPreparedBy($particularPreparedBy)
    {
        $this->particularPreparedBy = $particularPreparedBy;
    }

    /**
     * @return User
     */
    public function getParticularDeliveredBy()
    {
        return $this->particularDeliveredBy;
    }

    /**
     * @param User $particularDeliveredBy
     */
    public function setParticularDeliveredBy($particularDeliveredBy)
    {
        $this->particularDeliveredBy = $particularDeliveredBy;
    }

    /**
     * @return DateTime
     */
    public function getCreated()
    {
        return $this->created;
    }

    /**
     * @param DateTime $created
     */
    public function setCreated($created)
    {
        $this->created = $created;
    }

    /**
     * @return DateTime
     */
    public function getUpdated()
    {
        return $this->updated;
    }

    /**
     * @param DateTime $updated
     */
    public function setUpdated($updated)
    {
        $this->updated = $updated;
    }

    /**
     * @return string
     */
    public function getComment()
    {
        return $this->comment;
    }

    /**
     * @param string $comment
     */
    public function setComment($comment)
    {
        $this->comment = $comment;
    }

    /**
     * @return string
     */
    public function getProcess()
    {
        return $this->process;
    }

    /**
     * @param string $process
     */
    public function setProcess($process)
    {
        $this->process = $process;
    }

    /**
     * @return Invoice
     */
    public function getHmsInvoice()
    {
        return $this->hmsInvoice;
    }

    /**
     * @param Invoice $hmsInvoice
     */
    public function setHmsInvoice($hmsInvoice)
    {
        $this->hmsInvoice = $hmsInvoice;
    }


    /**
     * @return Particular
     */
    public function getAssignDoctor()
    {
        return $this->assignDoctor;
    }

    /**
     * @param Particular $assignDoctor
     */
    public function setAssignDoctor($assignDoctor)
    {
        $this->assignDoctor = $assignDoctor;
    }

    /**
     * @return InvoicePathologicalReport
     */
    public function getInvoicePathologicalReports()
    {
        return $this->invoicePathologicalReports;
    }

    /**
     * @return User
     */
    public function getSampleCollectedBy()
    {
        return $this->sampleCollectedBy;
    }

    /**
     * @param User $sampleCollectedBy
     */
    public function setSampleCollectedBy($sampleCollectedBy)
    {
        $this->sampleCollectedBy = $sampleCollectedBy;
    }

    /**
     * @return DateTime
     */
    public function getCollectionDate()
    {
        return $this->collectionDate;
    }

    /**
     * @param DateTime $collectionDate
     */
    public function setCollectionDate($collectionDate)
    {
        $this->collectionDate = $collectionDate;
    }

    /**
     * @return float
     */
    public function getCommission()
    {
        return $this->commission;
    }

    /**
     * @param float $commission
     */
    public function setCommission($commission)
    {
        $this->commission = $commission;
    }

    /**
     * @return int
     */
    public function getCode()
    {
        return $this->code;
    }

    /**
     * @param int $code
     */
    public function setCode($code)
    {
        $this->code = $code;
    }

    /**
     * @return string
     */
    public function getReportCode()
    {
        return $this->reportCode;
    }

    /**
     * @param string $reportCode
     */
    public function setReportCode($reportCode)
    {
        $this->reportCode = $reportCode;
    }

	/**
	 * Sets file.
	 *
	 * @param WebTheme $file
	 */
	public function setFile(?UploadedFile $file = null)
	{
		$this->file = $file;
	}

	/**
	 * Get file.
	 *
	 * @return WebTheme
	 */
	public function getFile()
	{
		return $this->file;
	}

	public function getAbsolutePath()
	{
		return null === $this->path
			? null
			: $this->getUploadRootDir(). $this->path;
	}

	public function getWebPath()
	{
		return null === $this->path
			? null
			: $this->getUploadDir().'/'.$this->path;
	}

	#[ORM\PostRemove]
    public function removeUpload()
	{
		if ($file = $this->getAbsolutePath()) {
			unlink($file);
		}
	}


	protected function getUploadRootDir()
	{
		return WEB_PATH.'/'.$this->getUploadDir();
	}

	protected function getUploadDir()
	{
		return 'uploads/domain/'.$this->getHmsInvoice()->getHospitalConfig()->getGlobalOption()->getId().'/hms/report/';
	}

	public function upload()
	{
		// the file property can be empty if the field is not required
		if (null === $this->getFile()) {
			return;
		}

		$filename = date('YmdHmi') . "_" . $this->getFile()->getClientOriginalName();

		$this->getFile()->move(
			$this->getUploadRootDir(),
			$filename
		);
		// set the path property to the filename where you've saved the file
		$this->path = $filename;

		// clean up the file property as you won't need it anymore
		$this->file = null;
	}

    /**
     * @return mixed
     */
    public function getAssignLabuser()
    {
        return $this->assignLabuser;
    }

    /**
     * @param mixed $assignLabuser
     */
    public function setAssignLabuser($assignLabuser)
    {
        $this->assignLabuser = $assignLabuser;
    }

    /**
     * @return string
     */
    public function getReportContent()
    {
        return $this->reportContent;
    }

    /**
     * @param string $reportContent
     */
    public function setReportContent($reportContent)
    {
        $this->reportContent = $reportContent;
    }

    /**
     * @return mixed
     */
    public function getAdmissionPatientParticular()
    {
        return $this->admissionPatientParticular;
    }

    /**
     * @param mixed $admissionPatientParticular
     */
    public function setAdmissionPatientParticular($admissionPatientParticular)
    {
        $this->admissionPatientParticular = $admissionPatientParticular;
    }

    /**
     * @return float
     */
    public function getDiscountPrice()
    {
        return $this->discountPrice;
    }

    /**
     * @param float $discountPrice
     */
    public function setDiscountPrice($discountPrice)
    {
        $this->discountPrice = $discountPrice;
    }

    /**
     * @return mixed
     */
    public function getInvoicePathologicalGroup()
    {
        return $this->invoicePathologicalGroup;
    }

    /**
     * @param mixed $invoicePathologicalGroup
     */
    public function setInvoicePathologicalGroup($invoicePathologicalGroup)
    {
        $this->invoicePathologicalGroup = $invoicePathologicalGroup;
    }


}

