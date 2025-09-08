<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 1/15/2018
 * Time: 08:38 AM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\EmailController;

class SendCourier extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:courier';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim Dutu Ke Rey Per 15 Menit';


    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $data = array();

        $con = '';

        $arrIGR = array(
            "01",
            "03",
            "04",
            "05",
            "06",
            "15",
            "16",
            "17",
            "18",
            "20",
            "21",
            "22",
            "25",
            "26",
            "27",
            "28",
            "31",
            "32",
            "33",
            "34",
            "35",
            "36",
            "37",
            "38",
            "39",
			"44",
			"1A"
        );

        foreach ($arrIGR as $igr_code) {
            try {
                $con = $this->getConnection($igr_code);

                $listPB = DB::connection($con)->table('tbtr_obi_h')
                    ->select(
                        'obi_kodeigr kdCabang',
                        '\'SJ\' || to_char(obi_tgltrans, \'RRRRMMDD\') || NVL(obi_nostruk,\'00000\') noAWB',
                        'nvl(amm_namapenerima, cus_namamember) nama',
                        'amm_namaalamat alamat',
                        'NVL(amm_hp, NVL(cus_tlpmember, cus_hpmember)) noTelp',
                        'NVL(obi_jrkekspedisi, 10) jarak',
                        'NVL(obi_kdekspedisi, \'-\') kendaraan',
                        'obi_notrans noTrans',
                        'TO_CHAR(obi_tgltrans,\'DDMMRRRR\') tglTrans'
                    )
                    ->join('tbtr_alamat_mm', function ($join) {
                        $join->on('obi_nopb', '=', 'amm_nopb');
                        $join->on('TRUNC(obi_tglpb)', '=', 'TRUNC(amm_tglpb)');
                        $join->on('obi_notrans', '=', 'amm_notrans');
                        $join->on('obi_kdmember', '=', 'amm_kodemember');
                    })
                    ->join('tbmaster_customer', 'obi_kdmember', '=', 'cus_kodemember')
                    ->where('obi_recid', '6')
                    ->where('TO_CHAR(obi_tgltrans, \'RRRRMMDD\')', '=', Carbon::now()->format('Ymd'))
                    ->where('obi_freeongkir', '<>', 'T')
                    ->get();

                $asd = Carbon::now()->format('Ymd');

                if (count($listPB) > 0) {
                    foreach ($listPB as $pb) {
                        $arrHeaders = array();

                        $noTrans = $pb->notrans;
                        $tglTrans = $pb->tgltrans;

                        $arrHeaders['kdCabang'] = $pb->kdcabang;
                        $arrHeaders['nama'] = $pb->nama;
                        $arrHeaders['awb'] = $pb->noawb;
                        $arrHeaders['alamat'] = $pb->alamat;
                        $arrHeaders['noTelp'] = $pb->notelp;
                        $arrHeaders['jarak'] = $pb->jarak;
                        $arrHeaders['kendaraan'] = $pb->kendaraan;
                        $arrHeaders['lat_alamat'] = -6.1253628;
                        $arrHeaders['lng_alamat'] = 106.796984;
                        $arrHeaders['detail'] =
                            DB::connection($con)->table('tbtr_packing_obi')
                                ->select(
                                    'pobi_nocontainer koli',
                                    DB::raw('COUNT(pobi_nocontainer) qty')
                                )
                                ->where('pobi_notransaksi', $noTrans)
                                ->where('TO_CHAR(pobi_tgltransaksi, \'DDMMRRRR\')', $tglTrans)
                                ->groupBy('pobi_nocontainer')
                                ->get();

                        array_push($data, $arrHeaders);
                    }
                }
            } catch (\Exception $e) {
                echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
                continue;
            }
        }

        $url = 'http://172.31.3.226:81/api/insertDUTU';
        //$url = 'http://172.31.2.118/aldoapi_sim/public/insertDUTU';

        $dataJSON = response()->json(['dutu' => $data]);

        $dataJSON = array();
        $dataJSON['dutu'] = $data;

        //$dataJSON['lala'] = "Rey";
        //$dataJSON['lulu'] = 100;

        //return json_encode($data);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dataJSON));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        //curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        //execute post
        $result = curl_exec($ch);

        return $result;
    }

    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }


    public function insertLogs($request, $fungsi, $resp)
    {
        $InputToLog = array();
        $iLogs = array();
        $iLogs['ip_client'] = '172.31.1.32';
        $iLogs['ip_server'] = '172.31.1.32';
        $iLogs['function'] = $fungsi;
        $iLogs['url'] = '$request';
        $iLogs['method'] = 'JOB';
        $iLogs['response'] = $resp;
        $iLogs['parameter'] = null;
        $iLogs['create_dt'] = Carbon::now();
        $iLogs['create_by'] = 'API';


        array_push($InputToLog, $iLogs);

        DB::connection('api_igr')->table('logs_aldoapi')->insert($InputToLog);
    }
}