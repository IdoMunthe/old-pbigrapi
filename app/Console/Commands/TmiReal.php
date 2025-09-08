<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 4/12/2019
 * Time: 9:06 AM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TmiReal extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tmi:real';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cek Item Realisasi Setelah Picking TMI !';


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
        /*-- LOGIN --*/
        $urlTmi = env('URL_TMI','-');
        
        if ($urlTmi == '-') {
            $response['code'] = 0;
            $response['message'] = 'URL TMI NOT VALID';
            return response()->json($response);
        }

        $token = $this->loginTMI($urlTmi);

        if ($token == 'FAILED') {
            $response['code'] = 0;
            $response['message'] = 'FAILED LOGIN';
            return response()->json($response);
        }


        /*-- GET PB - get_pb_after_sales --*/
        $klikCon = 'api_igr';
        $kdCabangError = '';

        try {
            $url = $urlTmi . 'get_pb_after_sales';
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization:' . $token]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

            //execute post
            $result = curl_exec($ch);

            //close connection
            curl_close($ch);

            $result = json_decode($result);

            if ($result->status == 1) {
                $mySqlPB = json_decode($result->message);
            } else {
                $response['code'] = 0;
                $response['message'] = 'TIDAK DITEMUKAN PB';
                return response()->json($response);
            }

        } catch (\Exception $e) {
            $response['code'] = 0;
            $response['message'] = 'FAILED GET DATA PB';
            $response['error'] = "$e";
            return response()->json($response);
        }

        if (count($mySqlPB) > 0) {
            foreach ($mySqlPB as $PB) {
                $con = '0';
                $idTrans = $PB->po_number;
                $igr_code = $PB->code;
                $time = strtotime($PB->created_at);
                $tglPB = date('d-m-Y', $time);

                if ($igr_code == $kdCabangError) {
                    continue;
                }

                $con = $this->getConnection($igr_code);

                if ($con != '0') {
                    Try {
                        $cekTrans = DB::connection($con)->table('tbtr_obi_h')
                            ->select('CASE WHEN TRUNC(sysdate) = TRUNC(obi_tglstruk) THEN 1 ELSE 0 END status')
                            ->where('obi_nopb', 'LIKE', $idTrans)
                            ->first();

                        $tableJualDetail = "";
                        if ($cekTrans->status == 1) {
                            $tableJualDetail = 'tbtr_jualdetail_interface';
                        }
                        else {
                            $tableJualDetail = 'tbtr_jualdetail';
                        }

                        $oraPB = DB::connection($con)->table('tbtr_obi_h h')
                            ->select('d.obi_prdcd product_code', 'nvl(trjd_quantity,\'0\') qty_order', 'nvl(trjd_unitprice,\'0\') price')
                            ->join('tbtr_obi_d d', function ($join) {
                                $join->on('h.obi_notrans', '=', 'd.obi_notrans');
                                $join->on('TRUNC(h.obi_tgltrans)', '=', 'TRUNC(d.obi_tgltrans)');
                            })
                            ->leftJoin($tableJualDetail, function ($join) {
                                $join->on('h.obi_nostruk', '=', 'trjd_transactionno');
                                $join->on('TRUNC(h.obi_tglstruk)', '=', 'TRUNC(trjd_transactiondate)');
                                $join->on('h.obi_kdmember', '=', 'trjd_cus_kodemember');
                                $join->on('h.obi_kdstation', '=', 'trjd_cashierstation');
                                $join->on('d.obi_prdcd', '=', 'trjd_prdcd');
                            })
                            ->where('h.obi_nopb', 'LIKE', $idTrans)
                            ->get();

                    } catch (\Exception $e) {
                        $kdCabangError = $igr_code;
                        continue;
                    }

                    if (count($oraPB) != 0) {

                        /*-- UPDATE REAL PB - update_stock_order --*/
                        try {

                            $url = $urlTmi . 'update_stock_order';

                            $postData["order_number"] = $idTrans;
                            $postData["order"] = json_encode($oraPB);

                            $ch = curl_init($url);
                            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
                            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization:' . $token]);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

                            //execute post
                            $result = curl_exec($ch);
                            
                            //close connection
                            curl_close($ch);
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                }
            }
            $response['code'] = 1;
            $response['message'] = 'DONE';
            return response()->json($response);

        } else {
            $response['code'] = 0;
            $response['message'] = 'EMPTY';
            return response()->json($response);
        }
    }

    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }

    public function getSimConnection($igr_code){
        $con = config('sim_connection.'.$igr_code);
        return $con;
    }

    public function loginTMI($urlTmi){
        try {
            $url = $urlTmi . 'login_tmi_machine_api';
            
            $postData["client_secret"] = env('CLIENT_SECRET','-');
            $postData["client_id"] = env('CLIENT_ID','-');

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

            //execute post
            $result = curl_exec($ch);

            //close connection
            curl_close($ch);

            return 'Bearer ' . json_decode($result)->access_token;

        } catch (\Exception $e) {
            return 'FAILED';
        }
    }
}