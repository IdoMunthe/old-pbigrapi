<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 6/14/2019
 * Time: 2:29 PM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TmiSetPB extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tmi:setpb';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cek PB TMI Sudah Diterima Oleh Cabang IGR !';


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


        /*-- GET PB --*/
        $klikCon = 'api_igr';
        
        try {

            $mySqlPB = DB::connection($klikCon)->table('pb_status as s')
                ->select('s.kdcabang as kdcabang', 's.nopb as nopb', 'h.kdmember as kdmember', 's.status as status')
                ->join('pb_header as h', function($row){
                    $row->on('s.kdcabang','=','h.kdcabang');
                    $row->on('s.nopb','=','h.nopb');
                })
                ->where('s.status', '<>', 'READY')
                ->where('s.flag_diterima', '=', 0)
                ->orderBy('s.create_dt', 'asc')
                ->get();

        } catch (\Exception $e) {
            $response['code'] = 0;
            $response['message'] = 'FAILED GET DATA PB';
            $response['error'] = "$e";
            return response()->json($response);

        }


        /*-- SET_RESULT_PB --*/
        if (count($mySqlPB) > 0) {
            foreach ($mySqlPB as $PB) {
                try {
                    $url = $urlTmi . 'set_result_pb';

                    $postData["po_number"] = $PB->nopb;
                    //STATUS = DONE --> 1 // TOLAK --> -1
                    if ($PB->status == "DONE") {
                        $postData["status_send_pb"] = '1';     
                    } else {
                        $postData["status_send_pb"] = '0'; 
                    }                    
                    $postData["member_code"] = $PB->kdmember;
                    $postData["branch_code"] = $PB->kdcabang;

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

                    //UPDATE FLAG DITERIMA - JIKA BERHASIL
                    if (json_decode($result)->status == '1') {
                        DB::connection($klikCon)->table('pb_status')
                            ->where('nopb', 'LIKE', $PB->nopb)
                            //->where('status', '=', 'DONE')
                            ->where('flag_diterima', '=', 0)
                            ->update([
                                'flag_diterima' => 1
                            ]);
                    } 

                } catch (\Exception $e) {
                    $response['code'] = 0;
                    $response['message'] = 'FAILED SET_RESULT_PB';
                    $response['error'] = "$e";
                    return response()->json($response);

                }
            }
            $response['code'] = 1;
            $response['message'] = 'DONE!';
            return response()->json($response);

        } else {
            $response['code'] = 0;
            $response['message'] = 'TIDAK ADA PB';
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