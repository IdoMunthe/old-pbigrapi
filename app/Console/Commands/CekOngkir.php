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

class CekOngkir extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cek:ongkir';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'UPDATE ONGKIR TIAP PAGI JAM 4';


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
        if (Schema::connection('klikigr')->hasTable('cabang_ongkir') == false or
            Schema::connection('klikigr')->hasTable('master_kendaraan') == false or
            Schema::connection('klikigr')->hasTable('ongkir_details') == false) {
            return "TABLE DOESN'T EXISTS";
        }

        $masterCabang = DB::connection('klikigr')->table('cabang_ongkir')
            ->get();

        foreach ($masterCabang as $cabang){
            echo "<br>$cabang->pulau";

            $arrCabang = explode(',', $cabang->kode_cabang);

            foreach($arrCabang as $igr_code){
                
                echo "<br> Cabang $igr_code = ";
                $con = $this->getConnection($igr_code);

                try{
                    DB::connection($con)->table('tbmaster_obi_ekspedisi')->delete();
                    DB::connection($con)->table('tbmaster_obi_zona')->delete();
                }
                catch(\Exception $e) {
                    echo " <" . $e->getMessage() . "> ";
                }


                try{
                    $cekKendaraan = DB::connection($con)->table('tbmaster_obi_zona')
                        ->join('tbmaster_obi_ekspedisi', function ($join) {
                            $join->on('toz_kodeekspedisi', '=', 'eks_kodeekspedisi');
                        })
                        ->count();
                }
                catch (\Exception $e){
                    echo " <" . $e->getMessage() . "> ";
                    continue;
                }

                echo " $cekKendaraan";

                if ($cekKendaraan == 0) {
                    $inputToEkspedisi = array();
                    $inputToZona = array();

                    $getData = DB::connection('klikigr')->table('ongkir_details as od')
                        ->join('master_kendaraan as mk', function ($join) {
                            $join->on('od.kendaraan_id', '=', 'mk.id');
                        })
                        ->join('cabang_ongkir as co', function ($join) {
                            $join->on('od.pulau_id', '=', 'co.id');
                        })
                        ->where('co.kode_cabang','like', '%'.$igr_code.'%')
                        ->get();

                    echo " - ".count($getData);

                    foreach($getData as $data){
                        $iKendaraan['eks_kodeigr'] = $igr_code;
                        $iKendaraan['eks_kodeekspedisi'] = str_pad($data->kendaraan_id, 3, '0', STR_PAD_LEFT);
                        $iKendaraan['eks_namaekspedisi'] = strtoupper($data->nama);
                        $iKendaraan['eks_create_by'] = 'JOB';
                        $iKendaraan['eks_create_dt'] = $data->created_at;
                        $iKendaraan['eks_modify_by'] = null;
                        $iKendaraan['eks_modify_dt'] = null;
                        $iKendaraan['eks_upload_dt'] = Carbon::today();

                        if (not(in_array($iKendaraan, $inputToEkspedisi))) {
                            array_push($inputToEkspedisi, $iKendaraan);
                        }

                        $iZona['toz_kdigr'] = $igr_code;
                        $iZona['toz_kode'] = 1;
                        $iZona['toz_nama'] = 'ZONA 1';
                        $iZona['toz_keterangan'] = 'DALAM KOTA';
                        $iZona['toz_kodeekspedisi'] = str_pad($data->kendaraan_id, 3, '0', STR_PAD_LEFT);
                        $iZona['toz_harga_a'] = $data->biaya_a;
                        $iZona['toz_kilo_a'] = $data->km_a;
                        $iZona['toz_harga_b'] = $data->biaya_b;
                        $iZona['toz_kilo_b'] = ($data->km_b == 0 ? null : $data->km_b);
                        $iZona['toz_harga_c'] = $data->biaya_c;
                        $iZona['toz_kilo_c'] = ($data->km_c == 0 ? null : $data->km_c);
                        $iZona['toz_kilo_max'] = ($data->km_max == 0 ? null : $data->km_max);
                        $iZona['toz_create_by'] = 'JOB';
                        $iZona['toz_create_dt'] = $data->created_at;
                        $iZona['toz_modify_by'] = strtoupper($data->modify_by);
                        $iZona['toz_modify_dt'] = $data->updated_at;
                        $iZona['toz_upload_dt'] = Carbon::today();
                        array_push($inputToZona, $iZona);
                    };

                    try{
                        DB::connection($con)->table('tbmaster_obi_ekspedisi')->insert($inputToEkspedisi);
                        DB::connection($con)->table('tbmaster_obi_zona')->insert($inputToZona);
                    }
                    catch(\Exception $e){
                        echo " <" . $e->getMessage() . ">";
                    }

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