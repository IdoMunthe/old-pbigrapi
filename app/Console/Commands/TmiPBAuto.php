<?php
/**
 * Created by PhpStorm.
 * User: Aldo
 * Date: 4/12/2019
 * Time: 9:10 AM
 */
namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TmiPBAuto extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tmi:pbauto';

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
        $klikCon = 'api_igr';

        try {
            $mySqlPB = DB::connection($klikCon)->table('pb_status as s')
                ->join('pb_header as h', function($join){
                    $join->on('s.nopb','=','h.nopb');
                    $join->on('s.kdcabang','=','h.kdcabang');
                })
                ->where('s.status', 'READY')
                ->orderBy('s.create_dt', 'asc')
                ->get();
        } catch (\Exception $e) {
            return "$e";
        }

        foreach ($mySqlPB as $PB) {
            $con = $this->getConnection($PB->kdcabang);

            $InputToD = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_OBI_D
            $InputToHisD = array(); //Array Berisikan Data Yang akan masuk ke Table TBHISTORY_OBI_D
            $InputToH = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_OBI_H
            $InputToAMM = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_ALAMAT_MM
            $InputToPKI = array(); //Array Berisikan Data Yang akan masuk ke Table PAJAK_KIGR

            $kdCabang = $PB->kdcabang;
            $member = $PB->kdmember;
            $member = strtoupper($member);
            $nopb = $PB->nopb;
            $nopo = $PB->nopo;
            $email = $PB->email;
            $namapenerima = $PB->namapenerima;
            $alamat = $PB->alamat;
            $nohp = $PB->nohp;
            $freekirim = $PB->freekirim;
            $namawp = $PB->namawp;
            $nowp = $PB->nowp;
            $alamatwp = $PB->alamatwp;
            $jarak = $PB->jarak;
            $adminFee = $PB->adminfee;
            $ekspedisi = $PB->ongkir;
            $potOngkir = $PB->potongkir;
            $iddevice = $PB->iddevice;
            $tglCarbon = Carbon::today();
            $tglNow = strtoupper(Carbon::now()->format('Y-m-d'));
            $zona = 0;
            $kodeWeb = "KlikIGR";
			
			$shippingService = "N"; 
			$minDelivery = '';
			$tempMinDelivery = $PB->create_dt; 
			
			if ($tempMinDelivery != '') {
				if ($kdCabang == '34') {
					// WIT
					$minDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $tempMinDelivery)->addHours(2);
					
				} else if ($kdCabang == '21' ||
						   $kdCabang == '27' ||
						   $kdCabang == '28' ||
						   $kdCabang == '31' ||
						   $kdCabang == '33' ||
						   $kdCabang == '1B' ||
						   $kdCabang == '1F' ||
						   $kdCabang == '1L' ||
						   $kdCabang == '1M') {
					// WITA
					$minDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $tempMinDelivery)->addHours(1);

				} else {
					// WIB
					$minDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $tempMinDelivery);
				}
			}
			
			$maxDelivery = '';
			if ($minDelivery->format('H') >= '12') {
				$maxDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $minDelivery->format('Y-m-d') . " 18:00:00")->addDays(1);
			} else {
				$maxDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $minDelivery->format('Y-m-d') . " 18:00:00");
			}
			
			/** CEK MEMBER ADA DI ORACLE? **/
            $cekMember = DB::connection($con)->table('tbmaster_customer')
                ->where(DB::raw('UPPER(cus_kodemember)'), '=', $member)
                ->count();
            if ($cekMember == 0) {
                DB::connection($klikCon)->table('pb_status')
                    ->where('nopb', 'LIKE', $nopb)
                    ->update(['status' => 'READY',
                        'keterangan' => "Member: $member Tidak Terdaftar di Database Cabang $kdCabang."
                    ]);
                continue;
            }
            /**             END           **/

            /** CEK PB SUDAH ADA DI ORACLE? **/
            $cekPB = DB::connection($con)->table('tbtr_obi_h')
                ->where('obi_nopb', '=', $nopb)
                ->where(DB::raw('upper(obi_kdMember)'), '=', $member)
                ->where(DB::raw('TO_CHAR(obi_tgltrans,\'YYYY-MM-DD\')'), '=', $tglNow)
                ->count();
            if ($cekPB > 0) {
                DB::connection($klikCon)->table('pb_status')
                    ->where('nopb', 'LIKE', $nopb)
                    ->update(['status' => 'DONE']);

                continue;
            }
            /**             END             **/

            /** CREATE NO TRANSAKSI **/
            if (in_array($kdCabang, config('global_var.db_postgre'))) {
				$noTrans = DB::connection($con)->table('tbtr_obi_h')
					->selectRaw("COALESCE(LPAD((MAX(obi_notrans)::numeric + 1)::varchar,5,'0'),'00001') notrans")
					->whereRaw('DATE(obi_tgltrans) = CURRENT_DATE')
					->get();
			} else {
				$noTrans = DB::connection($con)->table('tbtr_obi_h')
					->selectRaw("COALESCE(LPAD(TO_NUMBER(MAX(obi_notrans)) + 1,'5','0'),'00001') notrans")
					->whereRaw('TRUNC(obi_tgltrans) = TRUNC(sysdate)')
					->get();
			}
			
            $noTrans = $noTrans[0]->notrans;
			
            /**         END         **/

            /** PENENTUAN KLIK IGR / CORP **/
            $cekCor = explode('/', $nopb);
            if (strtoupper($cekCor[1]) == "COR") {
                $kodeWeb = "Corp";
            } elseif (strtoupper($cekCor[1]) == "OMM"){
                $kodeWeb = "WebMM";
            } elseif (strtoupper($cekCor[1]) == "TMI"){
                $kodeWeb = "TMI";
            } else {
                $kodeWeb = "KlikIGR";
            }
            /**            END            **/

            DB::beginTransaction();
            try {
                // GET ITEM
                $items = DB::connection($klikCon)->table('pb_detail')
                    ->select('plu', 'unit', 'frac', 'qty', 'harga')
                    ->where('nopb', $nopb)
                    ->orderBy('plu', 'asc')
                    ->get();

                $totalItem = count($items);
                $totalDiskon = 0;
                $totalCashback = 0;
                $totalHargaTnpPajak = 0;
                $totalHargaKnaPajak = 0;
                $dppHargaKnaPajak = 0;
                $ppnHargaKnaPajak = 0;

                $i = 1;
                /** MELENGKAPI DATA BARANG **/
                foreach ($items as $item){
                    $plu = $item->plu;
                    $qty = $item->qty;
                    $unit = $item->unit;
                    $frac = $item->frac;
                    $harga = $item->harga;
                    $dpp = 0;
                    $ppn = 0;
                    $diskon = 0;
                    $cashback = 0;
                    $kodePromosi = "";

                    /** Cek PLU ada di ProdMast **/
                    $query = DB::connection($con)->table('tbmaster_prodmast')
                        ->select(DB::raw('COALESCE(prd_frac,1) as "frac", 
                                          COALESCE(prd_minjual,1) as "minjual", 
                                          COALESCE(prd_flagbkp1,\'-\') || COALESCE(prd_flagbkp2,\'-\') as "flagbkp",
										  (COALESCE(prd_ppn,0) / 100) as ppnrate'
                                        )
                                )
                        ->where('prd_kodeigr', '=', $kdCabang)
                        ->where('prd_prdcd', '=', $plu)
                        ->first();

                    /** PLU TIDAK ADA DI PRODMAST **/
                    if (empty($query)) {
                        $totalItem = $totalItem - 1;
                        continue;
                    }

                    $frac = $query->frac;
                    $minJual = $query->minjual;
                    $flagbkp = $query->flagbkp;
					$ppnrate = 1 + ($query->ppnrate);

                    /** SET QTY **/
                    $qty = $qty * $frac;

                    /** SET HARGA **/
                    $harga = round($harga / $frac, 2);

                    /** PENENTUAN HARGA BARANG KENA PAJAK ATAU BUKAN**/
                    if ($flagbkp == 'YY') {
                        $dpp = round($harga / $ppnrate, 2);
                        $ppn = $harga - $dpp;
						$tempHarga = ($item->harga * $item->qty);
                        
						$totalHargaKnaPajak += $tempHarga;
						$dppHargaKnaPajak += round($tempHarga / $ppnrate, 2);
					    $ppnHargaKnaPajak += ($tempHarga - round($tempHarga / $ppnrate, 2));
                    } else {
                        $dpp = $harga;
                        $ppn = 0;
						$tempHarga = ($item->harga * $item->qty);
                        
						$totalHargaTnpPajak += $tempHarga;
                    }

                    /** HITUNG TOTAL DISKON DAN CASHBACK **/
                    $totalDiskon += $diskon;
                    $totalCashback += $cashback;

                    /** DATA INPUT TO TBTR_OBI_D **/
                    $iObiD['obi_tgltrans'] = $tglCarbon;
                    $iObiD['obi_notrans'] = $noTrans;
                    $iObiD['obi_prdcd'] = $plu;
                    $iObiD['obi_hargasatuan'] = $dpp;
                    $iObiD['obi_qtyorder'] = $qty;
                    $iObiD['obi_qtyrealisasi'] = 0;
                    $iObiD['obi_ppn'] = $ppn;
                    $iObiD['obi_diskon'] = $diskon;
                    $iObiD['obi_hpp'] = 0;
                    $iObiD['obi_kodealamat'] = '000';
                    $iObiD['obi_cashback'] = $cashback;
                    $iObiD['obi_kd_promosi'] = "";
                    $iObiD['obi_hargaweb'] = $item->harga;
                    array_push($InputToD, $iObiD);


                    /** DATA INPUT TO TBHISTORY_OBI_D **/
                    $iHisD['obi_nopb'] = $nopb;
                    $iHisD['obi_tglpb'] = $tglCarbon;
                    $iHisD['obi_tgltrans'] = $tglCarbon;
                    $iHisD['obi_notrans'] = $noTrans;
                    $iHisD['obi_seq'] = $i;
                    $iHisD['obi_prdcd'] = $plu;
                    $iHisD['obi_frac'] = $frac;
                    $iHisD['obi_minjual'] = $minJual;
                    $iHisD['obi_hargasatuan'] = $harga;
                    $iHisD['obi_qtyorder'] = $qty;
                    $iHisD['obi_qtyreal'] = 0;
                    $iHisD['obi_kodealamat'] = "000";
                    $iHisD['obi_hargaweb'] = $item->harga;
                    array_push($InputToHisD, $iHisD);

                    $i += 1;
                }

                /** CEK SUDAH ADA ALAMAT MM **/
                $cekAMM = DB::connection($con)->table('tbtr_alamat_mm')
                    ->where('amm_kodemember', '=', $member)
                    ->where('amm_nopb', '=', $nopb)
                    ->where(DB::raw('TO_CHAR(amm_tglpb,\'YYYY-MM-DD\')'), '=', $tglNow)
                    ->count();
                //BILA BELUM ADA, INSERT KE TBTR_ALAMAT_MM
                if ($cekAMM == 0) {
                    $iAMM['amm_kodeigr'] = $kdCabang;
                    $iAMM['amm_kodemember'] = $member;
                    $iAMM['amm_nopb'] = $nopb;
                    $iAMM['amm_tglpb'] = $tglCarbon;
                    $iAMM['amm_notrans'] = $noTrans;
                    $iAMM['amm_namapenerima'] = $namapenerima;
                    $iAMM['amm_namaalamat'] = $alamat;
                    $iAMM['amm_email'] = $email;
                    $iAMM['amm_hp'] = $nohp;
                    $iAMM['amm_create_by'] = "API";
                    $iAMM['amm_create_dt'] = $tglCarbon;
                    $iAMM['amm_tmi_device'] = $iddevice;
                    array_push($InputToAMM, $iAMM);
                }

                if (strtoupper($kodeWeb) == "CORP" || strtoupper($kodeWeb) == "WEBMM" || strtoupper($kodeWeb) == "TMI" || $member != "280676") {
                    if ($namawp == "" || $nowp == "" || $alamatwp == "") {
                        $getNWPW = DB::connection($con)->table('tbmaster_customer')
                            ->select(DB::raw(
                                "cus_namamember nama,
                                coalesce(cus_npwp, '000000000000000') npwp,
                                CASE WHEN pwp_alamat IS NOT NULL
                                    THEN COALESCE(PWP_ALAMAT, ' ') || ' ' || COALESCE(PWP_KELURAHAN, ' ') || ' ' || COALESCE(PWP_KOTA, ' ') || ' ' || COALESCE(PWP_KODEPOS, ' ')
                                    ELSE COALESCE(CUS_ALAMATMEMBER1, ' ') || ' ' || COALESCE(CUS_ALAMATMEMBER4, ' ') || ' ' ||COALESCE(CUS_ALAMATMEMBER2, ' ') || ' ' || COALESCE(CUS_ALAMATMEMBER3, ' ')
                                END alamat"
                            ))
                            ->leftJoin('tbmaster_npwp', function ($join) {
                                $join->on('pwp_kodemember', '=', 'cus_kodemember');
                            })
                            ->where('cus_kodemember', '=', $member)
                            ->first();

                        if (!empty($getNWPW)) {
                            $namawp = $getNWPW->nama;
                            $nowp = $getNWPW->npwp;
                            $alamatwp = $getNWPW->alamat;
                        }
                    }
                }

                /** CEK SUDAH ADA PAJAK KIGR **/
                if ($namawp != "" && $nowp != "" && $alamatwp != "") {
                    $cekPKI = DB::connection($con)->table('pajak_kigr')
                        ->where('pki_kodemember', '=', $member)
                        ->where('pki_nopb', '=', $nopb )
                        ->where(DB::raw('TO_CHAR(pki_tglpb,\'YYYY-MM-DD\')'), '=', $tglNow)
                        ->count();
                    //BILA BELUM ADA, INSERT KE PAJAK_KIGR
                    if ($cekPKI == 0) {
                        $iPKI['pki_kodeigr'] = $kdCabang;
                        $iPKI['pki_kodemember'] = $member;
                        $iPKI['pki_nopb'] = $nopb;
                        $iPKI['pki_tglpb'] = $tglCarbon;
                        $iPKI['pki_tgltrans'] = $tglCarbon;
                        $iPKI['pki_notrans'] = $noTrans;
                        $iPKI['pki_nama'] = $namawp;
                        $iPKI['pki_npwp'] = $nowp;
                        $iPKI['pki_alamat'] = $alamatwp;
                        $iPKI['pki_create_by'] = "API";
                        $iPKI['pki_create_dt'] = $tglCarbon;
                        array_push($InputToPKI, $iPKI);
                    }
                }

                /** SET DPP DAN PPN HARGA KENA PAJAK **/
                // $dppHargaKnaPajak = round($totalHargaKnaPajak / 1.1, 2);
                // $ppnHargaKnaPajak = round($dppHargaKnaPajak * 0.1, 2);

                $dppHargaKnaPajak = round($dppHargaKnaPajak);
                $ppnHargaKnaPajak = round($ppnHargaKnaPajak);

                /** DATA INPUT TO TBTR_OBI_H **/
                $iObiH['obi_kodeigr'] = $kdCabang;
                $iObiH['obi_nopb'] = $nopb;
                $iObiH['obi_tglpb'] = $tglCarbon;
                $iObiH['obi_tgltrans'] = $tglCarbon;
                $iObiH['obi_notrans'] = $noTrans;
                $iObiH['obi_kdmember'] = $member;
                $iObiH['obi_zona'] = $zona;
                $iObiH['obi_ttlorder'] = $dppHargaKnaPajak + $totalHargaTnpPajak;
                $iObiH['obi_ttlppn'] = $ppnHargaKnaPajak;
                $iObiH['obi_ttldiskon'] = $totalDiskon;
                $iObiH['obi_itemorder'] = $totalItem;
                $iObiH['obi_realorder'] = 0;
                $iObiH['obi_realppn'] = 0;
                $iObiH['obi_realdiskon'] = 0;
                $iObiH['obi_realitem'] = 0;
                $iObiH['obi_distributionfee'] = 0;
                $iObiH['obi_ekspedisi'] = $ekspedisi;
                $iObiH['obi_freeongkir'] = $freekirim;
                $iObiH['obi_jrkekspedisi'] = str_replace(",", ".", $jarak);
                $iObiH['obi_createby'] = "API";
                $iObiH['obi_createdt'] = $tglCarbon;
                $iObiH['obi_nopo'] = $nopo;
                $iObiH['obi_attribute2'] = $kodeWeb;

                $hariKerja = 6;
                if (date('w') == 0){
                    $hariKerja = 4;
                } elseif(date('w') == 1 || date('w') == 2) {
                    $hariKerja = 3;
                } else {
                    $hariKerja = 5;
                }

                if (date('H') >= '15') {
                    $hariKerja = $hariKerja + 1;
                }

                $iObiH['obi_expireddt'] = Carbon::today()->addDays($hariKerja);
				$iObiH['obi_shippingservice'] = $shippingService;
				$iObiH['obi_mindeliverytime'] = $minDelivery;
				$iObiH['obi_maxdeliverytime'] = $maxDelivery;

                array_push($InputToH, $iObiH);

                if ($totalItem == 0) {
                    DB::rollback();

                    DB::connection($klikCon)->table('pb_status')
                        ->where('nopb', 'LIKE', $nopb)
                        ->update(['status' => 'READY',
                            'keterangan' => "Semua PLU Ditolak."
                        ]);
                    continue;
                }


                /** INSERT DATA !!! **/
                if ($member == '40359') {
                    $con = $this->getSimConnection($kdCabang);
                }

                DB::connection($con)->table('tbtr_obi_h')->insert($InputToH);
                DB::connection($con)->table('tbtr_alamat_mm')->insert($InputToAMM);
                DB::connection($con)->table('pajak_kigr')->insert($InputToPKI);
                DB::connection($con)->table('tbtr_obi_d')->insert($InputToD);
                DB::connection($con)->table('tbhistory_obi_d')->insert($InputToHisD);


                DB::commit();

                echo "NEW PB --> IGR : $kdCabang - No PB : $nopb - Member : $member <br>";

                DB::connection($klikCon)->table('pb_status')
                    ->where('nopb', 'LIKE', $nopb)
                    ->update(['status' => 'DONE',
                        'keterangan' => $tglNow
                    ]);
            } catch (\Exception $e) {
                DB::rollback();

                DB::connection($klikCon)->table('pb_status')
                    ->where('nopb', 'LIKE', $nopb)
                    ->update(['status' => 'READY',
                        'keterangan' => $e->getMessage()
                    ]);
            }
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
}
