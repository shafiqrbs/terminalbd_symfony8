<?php

namespace App\Hospital\Entity;

use App\Hospital\Repository\DoctorInvoiceRepository;
use DateTime;
use App\Accounting\Entity\AccountBank;
use App\Accounting\Entity\AccountMobileBank;
use App\Accounting\Entity\Expenditure;
use App\User\Entity\User;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use App\Tool\Entity\Bank;
use App\Tool\Entity\TransactionMethod;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Invoice
 */
#[ORM\Table(name: 'hms_doctor_invoice')]
#[ORM\Index(name: 'IDX_HDI_CONFIG_PROCESS_UPDATED', columns: ['hospitalConfig_id', 'process', 'updated'])]
#[ORM\Entity(repositoryClass: DoctorInvoiceRepository::class)]
class DoctorInvoice
{
    /**
     * @var integer
     */
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\ManyToOne(targetEntity: HospitalConfig::class, inversedBy: 'doctorInvoices')]
    private $hospitalConfig;

    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: Invoice::class, inversedBy: 'doctorInvoices')]
    #[ORM\OrderBy(['updated' => 'DESC'])]
    private $hmsInvoice;

    #[ORM\ManyToOne(targetEntity: HmsCommission::class, inversedBy: 'doctorInvoices')]
    #[ORM\OrderBy(['name' => 'ASC'])]
    private $hmsCommission;

    #[ORM\ManyToOne(targetEntity: Particular::class)]
    private  $assignDoctor;


    #[ORM\OneToOne(targetEntity: Expenditure::class, mappedBy: 'doctorInvoice', cascade: ['remove'])]
    private  $expenditure;


    #[Gedmo\Blameable(on: 'create')]
    #[ORM\ManyToOne(targetEntity: User::class)]
    private  $createdBy;


    #[ORM\ManyToOne(targetEntity: User::class)]
    private  $approvedBy;

    /**
     * @var string
     */
    #[ORM\Column(name: 'paymentMethod', type: 'string', length: 30, nullable: true)]
    private $paymentMethod='Cash';


    #[ORM\ManyToOne(targetEntity: TransactionMethod::class, inversedBy: 'doctorInvoices')]
    private  $transactionMethod;

    #[ORM\ManyToOne(targetEntity: Bank::class, inversedBy: 'doctorInvoices')]
    private  $bank;

    #[ORM\ManyToOne(targetEntity: AccountBank::class, inversedBy: 'doctorInvoices')]
    private  $accountBank;


    #[ORM\ManyToOne(targetEntity: AccountMobileBank::class, inversedBy: 'doctorInvoices')]
    private  $accountMobileBank;

    /**
     * @var string
     */
    #[ORM\Column(name: 'paymentInWord', type: 'string', length: 255, nullable: true)]
    private $paymentInWord;

    /**
     * @var string
     */
    #[ORM\Column(name: 'process', type: 'string', length: 50, nullable: true)]
    private $process ='In-progress';


    /**
     * @var string
     */
    #[ORM\Column(name: 'hmsDoctorInvoice', type: 'string', length: 50, nullable: true)]
    private $hmsDoctorInvoice;

    /**
     * @var integer
     */
    #[ORM\Column(name: 'code', type: 'integer', nullable: true)]
    private $code;


    /**
     * @var string
     */
    #[ORM\Column(name: 'paymentMobile', type: 'string', length: 50, nullable: true)]
    private $paymentMobile;

    /**
     * @var string
     */
    #[ORM\Column(name: 'transactionId', type: 'string', length: 100, nullable: true)]
    private $transactionId;

    /**
     * @var string
     */
    #[ORM\Column(name: 'payment', type: 'decimal', precision: 10, scale: 0, nullable: true)]
    private $payment;


    /**
     * @var string
     */
    #[ORM\Column(name: 'comment', type: 'text', nullable: true)]
    private $comment;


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
     * @return HospitalConfig
     */
    public function getHospitalConfig()
    {
        return $this->hospitalConfig;
    }

    /**
     * @param HospitalConfig $hospitalConfig
     */
    public function setHospitalConfig($hospitalConfig)
    {
        $this->hospitalConfig = $hospitalConfig;
    }


    /**
     * @return string
     */
    public function getPaymentMethod()
    {
        return $this->paymentMethod;
    }

    /**
     * @param string $paymentMethod
     * Cash
     * Cheque
     * Giftcard
     * Bkash
     * Payment Card
     * Other
     */
    public function setPaymentMethod($paymentMethod)
    {
        $this->paymentMethod = $paymentMethod;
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
     * @return Bank
     */
    public function getBank()
    {
        return $this->bank;
    }

    /**
     * @param Bank $bank
     */
    public function setBank($bank)
    {
        $this->bank = $bank;
    }

    /**
     * @return integer
     */
    public function getCode()
    {
        return $this->code;
    }

    /**
     * @param integer $code
     */
    public function setCode($code)
    {
        $this->code = $code;
    }

    /**
     * @return string
     */
    public function getPayment()
    {
        return $this->payment;
    }

    /**
     * @param string $payment
     */
    public function setPayment($payment)
    {
        $this->payment = $payment;
    }

    /**
     * @return User
     */
    public function getCreatedBy()
    {
        return $this->createdBy;
    }

    /**
     * @param User $createdBy
     */
    public function setCreatedBy($createdBy)
    {
        $this->createdBy = $createdBy;
    }

    /**
     * @return User
     */
    public function getApprovedBy()
    {
        return $this->approvedBy;
    }

    /**
     * @param User $approvedBy
     */
    public function setApprovedBy($approvedBy)
    {
        $this->approvedBy = $approvedBy;
    }

    /**
     * @return AccountBank
     */
    public function getAccountBank()
    {
        return $this->accountBank;
    }

    /**
     * @param AccountBank $accountBank
     */
    public function setAccountBank($accountBank)
    {
        $this->accountBank = $accountBank;
    }

    /**
     * @return TransactionMethod
     */
    public function getTransactionMethod()
    {
        return $this->transactionMethod;
    }

    /**
     * @param TransactionMethod $transactionMethod
     */
    public function setTransactionMethod($transactionMethod)
    {
        $this->transactionMethod = $transactionMethod;
    }

    /**
     * @return AccountMobileBank
     */
    public function getAccountMobileBank()
    {
        return $this->accountMobileBank;
    }

    /**
     * @param AccountMobileBank $accountMobileBank
     */
    public function setAccountMobileBank($accountMobileBank)
    {
        $this->accountMobileBank = $accountMobileBank;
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
     * @return string
     */
    public function getPaymentInWord()
    {
        return $this->paymentInWord;
    }

    /**
     * @param string $paymentInWord
     */
    public function setPaymentInWord($paymentInWord)
    {
        $this->paymentInWord = $paymentInWord;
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
     * @return string
     */
    public function getPaymentMobile()
    {
        return $this->paymentMobile;
    }

    /**
     * @param string $paymentMobile
     */
    public function setPaymentMobile($paymentMobile)
    {
        $this->paymentMobile = $paymentMobile;
    }

    /**
     * @return string
     */
    public function getTransactionId()
    {
        return $this->transactionId;
    }

    /**
     * @param string $transactionId
     */
    public function setTransactionId($transactionId)
    {
        $this->transactionId = $transactionId;
    }

    /**
     * @return HmsCommission
     */
    public function getHmsCommission()
    {
        return $this->hmsCommission;
    }

    /**
     * @param HmsCommission $hmsCommission
     */
    public function setHmsCommission($hmsCommission)
    {
        $this->hmsCommission = $hmsCommission;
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
     * @return string
     */
    public function getHmsDoctorInvoice()
    {
        return $this->hmsDoctorInvoice;
    }

    /**
     * @param string $hmsDoctorInvoice
     */
    public function setHmsDoctorInvoice($hmsDoctorInvoice)
    {
        $this->hmsDoctorInvoice = $hmsDoctorInvoice;
    }

    /**
     * @return Expenditure
     */
    public function getExpenditure()
    {
        return $this->expenditure;
    }

    /**
     * Sets file.
     *
     * @param Particular $file
     */
    public function setFile(?UploadedFile $file = null)
    {
        $this->file = $file;
    }

    /**
     * Get file.
     *
     * @return Particular
     */
    public function getFile()
    {
        return $this->file;
    }

    public function getAbsolutePath()
    {
        return null === $this->path
            ? null
            : $this->getUploadRootDir().'/'.$this->path;
    }

    public function getWebPath()
    {
        return null === $this->path
            ? null
            : $this->getUploadDir().'/'.$this->path;
    }

    protected function getUploadRootDir()
    {
        return WEB_PATH.'/'.$this->getUploadDir();
    }

    protected function getUploadDir()
    {
        return 'uploads/domain/'.$this->getHospitalConfig()->getGlobalOption()->getId().'/hms/';
    }

    public function upload()
    {
        // the file property can be empty if the field is not required
        if (null === $this->getFile()) {
            return;
        }

        // use the original file name here but you should
        // sanitize it at least to avoid any security issues

        // move takes the target directory and then the
        // target filename to move to
        $filename = date('YmdHmi') . "_" . $this->getFile()->getClientOriginalName();
        $this->getFile()->move(
            $this->getUploadRootDir(),
            $filename
        );

        // set the path property to the filename where you've saved the file
        $this->path = $filename ;

        // clean up the file property as you won't need it anymore
        $this->file = null;
    }

}

