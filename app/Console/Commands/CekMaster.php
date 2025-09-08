<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 5/7/2018
 * Time: 3:13 PM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CekMaster extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cek:master';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'UPDATE MASTER PAYMENT - MASTER SHIPPING';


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
        if (Schema::connection('klikigr')->hasTable('payment_types') == false or
            Schema::connection('klikigr')->hasTable('shipping_dtl') == false) {
            return "TABLE DOESN'T EXISTS";
        }
		
		$getDataPayment = DB::connection('klikigr')->table('payment_types')->get();
		$getDataShipping = DB::connection('klikigr')->table('shipping_dtl')->get();

        $masterCabang = DB::connection('klikigr')->table('branches')
            ->where('kode_igr', '<>', '00')
			->orderBy('kode_igr', 'asc')
            ->get();

        foreach ($masterCabang as $cabang){ 
            $igr_code = $cabang->kode_igr;
            $con = $this->getConnection($igr_code);
            echo "<br> IGR CODE = $igr_code <br>";

            try{
                DB::connection($con)->table('master_payment_klikigr')->delete();
                DB::connection($con)->table('master_shipping_klikigr')->delete();
            }
            catch(\Exception $e) {
                echo " <" . $e->getMessage() . "> ";
            }

            try{
                $cekPayment = DB::connection($con)->table('master_payment_klikigr')
                    ->count();

                $cekShipping = DB::connection($con)->table('master_shipping_klikigr')
                    ->count();
            }
            catch (\Exception $e){
                echo " <" . $e->getMessage() . "> ";
                continue;
            }

            //master_payment_klikigr
            if ($cekPayment == 0) {
                $inputToPayment = array();

                foreach($getDataPayment as $data){
                    $iPayment['id'] = $data->id;
                    $iPayment['payment_type'] = $data->payment_type;
                    $iPayment['min_amount'] = $data->min_amount;
                    $iPayment['expiry_in_minutes'] = $data->expiry_in_minutes;
                    $iPayment['description'] = $data->desc;
                    $iPayment['type_fee'] = $data->type_fee;
                    $iPayment['nominal_fee'] = $data->nominal_fee;
                    $iPayment['create_by'] = 'JOB';
                    $iPayment['create_dt'] = Carbon::now();

                    if (not(in_array($iPayment, $inputToPayment))) {
                        array_push($inputToPayment, $iPayment);
                    }
                };
                try{
                    DB::connection($con)->table('master_payment_klikigr')->insert($inputToPayment);
                }
                catch(\Exception $e){
                    echo " <" . $e->getMessage() . ">";
                }
            }

            //master_shipping_klikigr
            if ($cekShipping == 0) {
                $inputToShipping = array();

                foreach($getDataShipping as $data){
                    $iShipping['id'] = $data->id;
                    $iShipping['title'] = $data->title;
                    $iShipping['description'] = $data->description;
                    $iShipping['fee'] = $data->fee;
                    $iShipping['create_by'] = 'JOB';
                    $iShipping['create_dt'] = Carbon::now();

                    if (not(in_array($iShipping, $inputToShipping))) {
                        if (strpos(strtoupper($data->title), 'GRAB') !== false) {
                            continue;
                        } else {
                            array_push($inputToShipping, $iShipping);
                        }
                    }
                };

                //99 EKSPEDISI LAINNYA
                $iShipping['id'] = '99';
                $iShipping['title'] = 'Ekspedisi Lainnya';
                $iShipping['description'] = 'Estimasi 1-2 hari';
                $iShipping['fee'] = 0;
                $iShipping['create_by'] = 'JOB';
                $iShipping['create_dt'] = Carbon::now();

                if (not(in_array($iShipping, $inputToShipping))) {
                    array_push($inputToShipping, $iShipping);
                }

                try{
                    DB::connection($con)->table('master_shipping_klikigr')->insert($inputToShipping);
                }
                catch(\Exception $e){
                    echo " <" . $e->getMessage() . ">";
                }
            }
        }
        return "<br> DONE";
    }

    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }
}