<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 4/12/2019
 * Time: 9:01 AM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TmiStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tmi:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cek Status, Untuk Update Barang dan Reminder Admin TMI !';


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


        /*-- GET PB - get_pb_progress --*/
        $kdCabangError = '';

        try {
            $url = $urlTmi . 'get_pb_progress';
            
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

                $status = $PB->status_id;

                if ($igr_code == $kdCabangError) {
                    continue;
                }

                $con = $this->getConnection($igr_code);

                if ($con != '0') {
                    try {
                        $oraPB = DB::connection($con)->table('tbtr_obi_h')
                            ->where('obi_nopb', $idTrans)
                            ->first();

                    } catch (\Exception $e) {
                        $kdCabangError = $igr_code;
                        continue;
                    }

                    if (!empty($oraPB)) {
                        $newStatus = '0';
                        switch (substr($oraPB->obi_recid, 0, 1)) {
                            case '1' :                      // Siap Picking
                                $newStatus = '2';
                                break;    // -> '2'
                            case '2' :                      // Siap Packing
                                $newStatus = '2';
                                break;    // -> '2'
                            case '3' :                      // Siap Draft Struk
                                $newStatus = '3';
                                break;    // -> '3'
                            case '4' :                      // Konfirmasi Pembayaran
                                $newStatus = '4';
                                break;    // -> '4'
                            case '5' :                      // Siap Struk
                                $newStatus = '5';
                                break;    // -> '5'
                            case '6' :                      // Selesai Struk
                                $newStatus = '6';
                                break;    // -> '6'
                            case 'B' :                      // Transaksi Batal
                                $newStatus = '9';
                                break;    // -> '9'
                            case '7' :                      // Set Ongkir
                                $newStatus = '3';
                                break;    // -> '3'
                            default :
                                $newStatus = '1';
                        }

                        if (($status == '6' || $status == '7') && ($newStatus == '6' || $newStatus == '7')) { // '6'
                            if ($oraPB->obi_tglstruk === null) {
                            } else {
                                $tglStruk = explode(' ', $oraPB->obi_tglstruk);
                                $newTglStruk = Carbon::createFromFormat('Y-m-d', $tglStruk[0]);

                                if (date_diff($newTglStruk, Carbon::today())->d >= 1) {
                                    $newStatus = '7';
                                }

                                if (date_diff($newTglStruk, Carbon::today())->d >= 2 && $newStatus = '7') {
                                    $newStatus = '8';
                                }
                            }
                        }

                        if ($status != $newStatus or ($status == '9' && $newStatus != '9')) { // '9'
                            
                            /*-- UPDATE PB - update_status_order --*/
                            try {

                                $url = $urlTmi . 'update_status_order';

                                $postData["order_number"] = $idTrans;
                                $postData["status_order"] = $newStatus;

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
            }
            $response['code'] = 1;
            $response['message'] = 'DONE';
            return response()->json($response);

        } else {
            $response['code'] = 0;
            $response['message'] = 'EMPTY';
            return response()->json($response);
        }
		return 'DONE';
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