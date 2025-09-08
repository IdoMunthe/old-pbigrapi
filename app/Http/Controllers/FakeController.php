<?php

namespace App\Http\Controllers;

ini_set('max_execution_time', 6000);
ini_set('memory_limit', '2G');

use App\Http\Requests;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Chrisbjr\ApiGuard\Http\Controllers\ApiGuardController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

class FakeController extends ApiGuardController
{
    public function sendEmail($data) {
        try {
            Mail::queue('email.exception', $data, function ($message) {
                $message->from(env('MAIL_FROM'), env('MAIL_NAME'));
                $message->to('michaelroynaldo17@gmail.com');
            });
        } catch(\Exception $e){
        }
    }

    public function insertLogs(Request $request, $fungsi, $resp, $kdigr, $nopb, $jamSendPB, $jamTerimaPB){
        $InputToLog = array();
        $iLogs = array();
        $iLogs['ip_client'] = $request->getClientIp();
        $iLogs['ip_server'] = $request->getHost();
        $iLogs['function'] = $fungsi;
        $iLogs['url'] = $request->fullUrl();
        $iLogs['method'] =  $request->method();
		$iLogs['kode_igr'] =  $kdigr;
		$iLogs['no_pb'] =  $nopb;
        $iLogs['response'] = $resp;
        $iLogs['parameter'] = json_encode($request->all());
		$iLogs['jam_send_pb'] = $jamSendPB;
		$iLogs['jam_terima_pb'] = $jamTerimaPB;
        $iLogs['create_dt'] = Carbon::now();
        $iLogs['create_by'] = config('global_var.create_by');


        array_push($InputToLog, $iLogs);

        DB::connection('api_igr')->table(config('global_var.log_pbigrapi'))->insert($InputToLog);

        if ($iLogs['response'] != 'SUKSES!'){
            //$this->sendEmail($iLogs);
        }
    }
	
	public function uploadPB_v2(Request $request){
		$jamSendPB = Carbon::now();
		$jamTerimaPB = NULL;
		
		$kdCabang = $request->kdCabang;
		$noPB = $request->noPB;
		$splitAnggota = explode('/', $request->noAnggota);
		$member = $splitAnggota[0];
		$member = strtoupper($member);
		
		try {
			// MAINTENANCE
			/*
			$response['status'] = 0;
			$response['pesan'] = "MAINTENANCE DATABASE";
			
			$this->insertLogs($request, 'uploadPBv2', "MAINTENANCE DATABASE", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
			
			return response()->json($response);
			*/
			
			$cekPB = DB::connection('api_igr')->table(config('global_var.pb_online'))
						 ->where('kode_igr', '=', $kdCabang)
						 ->where('kode_member', '=', $member)
						 ->where('no_pb', '=', $noPB)
						 ->count();
			
			if ($cekPB > 0) {
				$response['status'] = 1;
				$response['pesan'] = "SUKSES! Sudah Pernah Terima PB";
				
				$jamTerimaPB = Carbon::now();
				$this->insertLogs($request, 'uploadPBv2', "SUKSES! Sudah Pernah Terima PB", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);			
			} else {
				// INSERT PB_ONLINE
				$InputToPB = array();
				$iPB = array();
				$iPB['kode_igr'] = $kdCabang;
				$iPB['kode_member'] = $member;
				$iPB['no_pb'] = $noPB;
				$iPB['json_pb'] = json_encode($request->all());
				$iPB['jam_terima_pb'] =  Carbon::now();
				$iPB['create_dt'] = Carbon::now();
				
				array_push($InputToPB, $iPB);
				DB::connection('api_igr')->table(config('global_var.pb_online'))->insert($InputToPB);			
				
				$response['status'] = 1;
				$response['pesan'] = "SUKSES!";
				
				$jamTerimaPB = Carbon::now();
				$this->insertLogs($request, 'uploadPBv2', "SUKSES!", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
			}
			
		} catch(\Exception $e){
			$response['status'] = 0;
			$response['pesan'] = "GAGAL INSERT KE DB";
			
			$this->insertLogs($request, 'uploadPBv2', "GAGAL INSERT KE DB", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
        }
		return response()->json($response);
	}
	
	public function uploadPB_NEW(Request $request){
		if (in_array($request->kdCabang, config('global_var.db_postgre'))) {
			$response = $this->uploadPB_Postgre($request);
		} 
		else {
			$response = $this->uploadPB($request);
		}
		/*
		elseif ($request->kdCabang == '05' 
		) {
			$response = $this->uploadPB_Postgre($request);
			$response = $this->uploadPB($request);
		} 
		*/
		return $response;
	}

    public function uploadPB(Request $request, $pushManual = 0){
        DB::beginTransaction();
		
		$jamSendPB = Carbon::now();
		$jamTerimaPB = NULL;

        try {
            /** DECODE PARAMETER JSON **/
            $order = json_decode($request->order);
            $kupons = json_decode($request->kupon);
            $promos = json_decode($request->promo);
            
            /** VARIABLE **/
            $kdCabang = $request->kdCabang;
			$noPB = $request->noPB;
			$flagSPI = 0;
			
			/** CHECK PENDING **/
			$cekPending = DB::connection('api_igr')->table(config('global_var.pb_pending'))
							 ->where('kode_igr', '=', $kdCabang)
							 ->whereRaw('flag = 1')
							 ->whereRaw('mulai_pending < now()')
							 ->whereRaw('selesai_pending > now()')
							 ->count();
			if($cekPending > 0) {
				$response['status'] = 0;
				$response['pesan'] = "GAGAL! PB " . $kdCabang . " Dipending";
				DB::rollback();

				DB::beginTransaction();
				$this->insertLogs($request, 'uploadPB', "GAGAL! PB " . $kdCabang . " dipending", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
				DB::commit();
				
				return response()->json($response);
			}

            $splitAnggota = explode('/', $request->noAnggota);
            $member = $splitAnggota[0];
            $member = strtoupper($member);
            $noTrans = "";
            
            $noPO = substr($request->noPO, 0, 20);
            $alamat = $request->Alamat;
            $freeKirim = $request->freeKirim;
            $namaPenerima = $request->namaPenerima;
            $namaWP = $request->namaWP;
            $noWP = $request->noWP;
            $alamatWP = $request->alamatWP;

            $splitJarak = explode(' ', $request->jarak);
            $jarak = $splitJarak[0];

            $tglCarbon = Carbon::today();
			$tglNow = strtoupper(Carbon::now()->format('d-M-y'));
			$tglJam = Carbon::now();
            $noHP = $request->noHp;
            $email = $request->email;
			$noPenerima = $request->nomorPenerima;

            $zona = 0;
			$ongkirH = $request->ongkir;
            $ongkir = $request->ongkir; 
            $ekspedisi = $request->ekspedisi;

            $flagBayar = $request->flagBayar;
            $idBayar = $request->idBayar;
            $tipeBayar = $request->tipeBayar;
            $tempTglBayar = $request->tglBayar; 
            if ($tempTglBayar != "") {
                $tglBayar = Carbon::createFromFormat('Y-m-d H:i:s', $tempTglBayar);    
            }
            else {
                $tglBayar = "";
            }
            
            $noReference = $request->noReference;
            $noReferencePartner = $request->noReferencePartner;
            $paymentCode  = $request->paymentCode;
            $ttlBayar = $request->ttlBayar;
            $adminFee = $request->adminFee;
            $potOngkir = $request->potOngkir; 
			
			$paySaldo = $request->pembayaran_saldo == '' ? 0 : $request->pembayaran_saldo;
            $payPoint = $request->pembayaran_poin == '' ? 0 : $request->pembayaran_poin;
			$payVirtual = $request->pembayaran_virtual == '' ? 0 : $request->pembayaran_virtual;
			if($payVirtual == 0) {
				$payVirtual = $ttlBayar;
			}
			$payVirtual = $ttlBayar - $payPoint - $paySaldo;
			
			$pincode = $request->cod_pincode;
			
			$con = $this->getConnection($kdCabang);
			
			if($kdCabang == ''){
				$response['status'] = 0;
                $response['pesan'] = "kdCabang Kosong!";
				DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "kdCabang Kosong!", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();
				
                return response()->json($response);
			}
			
			//** FLAG SPI
			$flagIGR = 0;
			$flagSPI = DB::connection($con)->table('tbmaster_perusahaan')
                ->whereRaw('UPPER(prs_singkatancabang) LIKE \'SPI%\'')
                ->count();
				
			if ($flagSPI > 0) {
				$flagIGR = 0;
				$flagIGR = DB::connection($con)->table('tbmaster_spi')
				             ->whereRaw('UPPER(COALESCE(spi_flaghh,\'HD\')) = \'H\' OR UPPER(COALESCE(spi_flaghh,\'HD\')) = \'HH\'')
							 ->count();
				$shippingService = '';
				$minDelivery = '';
				$maxDelivery = '';
			} else {
				$flagIGR = 1;
				$shippingService = $request->shippingservices; 
				$minDelivery = '';
				$tempMinDelivery = $request->mindeliverytime; 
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
				$tempMaxDelivery = $request->maxdeliverytime; 
				if ($tempMaxDelivery != '') {
					$maxDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $tempMaxDelivery);    
				}
			}

            //m = number of month       //y = 2 digit year
            //M = name of month         //Y = 4 digit year
            $arrItem = array();
            if (empty($order)) {
                $response['status'] = 0;
                $response['pesan'] = "Item Yang Diorder Kosong.";
                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "Item Yang Diorder Kosong.", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
			
            foreach ($order as $row) {
                $item = array();
                //Data Dari WEB
                $item['plu'] = $row->PLU;
                $item['satuan'] = $row->unit;
                $item['hargaWeb'] = ROUND(($row->subtotal + $row->disc) / $row->qty, 3); // $row->harga;
                $item['hargaWebNoFrac'] = ROUND(($row->subtotal + $row->disc) / $row->qty, 3); // $row->harga;
                $item['qty'] = $row->qty;
                $item['qtyNoFrac'] = $row->qty;

                //-----------------
                //Data dari ORACLE
                $item['hargaProdMast'] = 0; //Dari Oracle
                $item['diskon'] = $row->disc / $row->qty; //Promo MD
                $item['diskonFix'] = $row->disc; //Promo MD
                $item['cashback'] = 0; // Promo MKT
                $item['kodePromosi'] = "";

                $item['satuanJual'] = substr($row->PLU, -1); //Satuan Jual (Digit terakhir PLU)
                $item['frac'] = 1; // Fraction ProdMast
                $item['minJual'] = 1; // minJual ProdMast
                //-----------------
                $item['hargaFix'] = 0; //Harga Fix tanpa adanya selisih
				
				if ($flagSPI > 0) {
					$item['panjang'] = $row->panjang;
					$item['lebar'] = $row->lebar;
					$item['tinggi'] = $row->tinggi;
					$item['berat'] = $row->berat;
				} else {
					$item['panjang'] = '';
					$item['lebar'] = '';
					$item['tinggi'] = '';
					$item['berat'] = '';
				}

                if (in_array($item, $arrItem)){
                    continue;
                }
                array_push($arrItem, $item);
            }

            $kodeWeb = "KlikIGR";
            $totalItem = count($order);
            $totalDiskon = 0;
            $totalCashback = 0;
            $totalHargaTnpPajak = 0;
            $totalHargaKnaPajak = 0;
            $dppHargaKnaPajak = 0;
            $ppnHargaKnaPajak = 0;

            $response = array();
            $PLUtolak = array(); //Array Berisikan PLU-plu yang ditolak
            $PLUselisih = array(); //Array Berisikan PLU-plu yang harganya selisih
            $InputToSelisih = array(); //Array Berisikan Data Yang akan masuk ke Table TBHISTORY_SELISIH_KIGR
            $InputToD = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_OBI_D
            $InputToHisD = array(); //Array Berisikan Data Yang akan masuk ke Table TBHISTORY_OBI_D
            $InputToH = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_OBI_H
            $InputToAMM = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_ALAMAT_MM
            $InputToPKI = array(); //Array Berisikan Data Yang akan masuk ke Table PAJAK_KIGR
            $InputToPAY = array(); //Array Berisikan Data Yang akan masuk ke Table PAYMENT_KLIKIGR
            $InputToKPN = array(); //Array Berisikan Data Yang akan masuk ke Table KUPON_KLIKIGR
            $InputToPRO = array(); //Array Berisikan Data Yang akan masuk ke Table PROMO_KLIKIGR
            $InputToPROPLU = array(); //Array Berisikan Data Yang akan masuk ke Table PROMO_KLIKIGR_PLU
            /**    END   **/


            /** PENENTUAN KLIK IGR / CORP **/
            $cekCor = explode('/', $request->noPB);
            if (strtoupper($cekCor[1]) == "COR") {
                $kodeWeb = "Corp";
            } elseif (strtoupper($cekCor[1]) == "OMM"){
                $kodeWeb = "WebMM";
            } elseif (strtoupper($cekCor[1]) == "SPI"){
                $kodeWeb = "SPI";
			} elseif (strtoupper($cekCor[1]) == "500"){
                $kodeWeb = "PT.500";
            }else {
                $kodeWeb = "KlikIGR";
            }
            /**            END            **/
			
			if ($kodeWeb == "SPI") {
				$flagSPI = 1;
			}
			
            /** CEK MEMBER ADA DI ORACLE? **/
            $cekMember = DB::connection($con)->table('tbmaster_customer')
                ->where('UPPER(cus_kodemember)', '=', $member)
                ->count();
            if ($cekMember == 0) {
                $response['status'] = 0;
                $response['pesan'] = "Member: $member Tidak Terdaftar di Database Cabang $kdCabang.";
                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "GAGAL! Member: $member Tidak Terdaftar di Database Cabang $kdCabang.", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
            /**             END           **/

            /** CEK PB SUDAH ADA DI ORACLE? **/
            $cekPB = DB::connection($con)->table('tbtr_obi_h h')
                ->where('h.obi_nopb', '=', $noPB)
                ->where('upper(h.obi_kdMember)', '=', $member)
                ->count();

            if ($cekPB > 0) {
                $response['status'] = 1;
                $response['pesan'] = "No PB: $noPB Oleh Member: $member Sudah Ada Di Database Cabang $kdCabang";

                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "SUKSES! No PB: $noPB Oleh Member: $member Sudah Ada Di Database Cabang $kdCabang", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
            /**             END             **/

            /** GET TGL ORACLE **/
            $getTgl = DB::connection($con)->select(DB::raw('SELECT trunc(sysdate) as tglnow FROM DUAL'));
            $tglCarbon = $getTgl[0]->tglnow;
            $tglNow = $getTgl[0]->tglnow;
            /**      END      **/

            /** CREATE NO TRANSAKSI **/
            // $noTrans = DB::connection($con)->getSequence()->nextValue('SEQ_KLIKIGR');
            // $noTrans = str_pad($noTrans, 5, "0", STR_PAD_LEFT);

            $noTrans = DB::connection($con)->table('tbtr_obi_h h')
				->selectRaw("COALESCE(LPAD(TO_NUMBER(MAX(obi_notrans)) + 1,'5','0'),'00001') notrans")
				->whereRaw('TRUNC(obi_tgltrans) = TRUNC(sysdate)')
                ->get();
            $noTrans = $noTrans[0]->notrans;
            /**         END         **/

            $i = 1;
            /** MELENGKAPI DATA BARANG **/
            foreach ($arrItem as $item) {
                /** GET PLU **/
                $query = DB::connection($con)->table('tbmaster_prodmast')
                    ->select(DB::raw('NVL(prd_frac,1) as "frac", 
                                      NVL(prd_minjual,1) as "minjual", 
                                      NVL(prd_flagbkp1,\'N\') || NVL(prd_flagbkp2,\'N\') as "flagbkp",
									  NVL(UPPER(prd_unit), \'PCS\') as "unit",
									  (NVL(prd_ppn,0) / 100) as ppnrate'
                                    )
                            )
                    ->where('prd_kodeigr', '=', $kdCabang)
                    ->where('prd_prdcd', '=', $item['plu'])
                    ->first();

                if (empty($query)) {
                    $tolakan = array();
                    $tolakan['plu'] = $item['plu'];
                    $tolakan['pesan'] = "PLU tidak ada di PRODMAST.";
                    array_push($PLUtolak, $tolakan);

                    $totalItem = $totalItem - 1;
                    continue;
                }

                $item['frac'] = $query->frac;
				$item['fracSPI'] = $query->frac;
				//if ($flagSPI > 0) {
				//	$item['frac'] = 1;
				//}
				
				if ($query->unit == 'KG' && $item['frac'] == 1000) {
					$item['frac'] = 1;
				}
				
                $item['minJual'] = $query->minjual;
                $flagbkp = $query->flagbkp;
				$ppnrate = 1 + ($query->ppnrate);
				
                /** CEK JUMLAH PESANAN**/
                if (empty($item['qty'])) {
                    $tolakan = array();
                    $tolakan['plu'] = $item['plu'];
                    $tolakan['pesan'] = "Tidak ada jumlah pesanan.";
                    array_push($PLUtolak, $tolakan);

                    $totalItem = $totalItem - 1;
                    continue;
                }

                /** CEK HARGA WEB**/
                if (empty($item['hargaWeb'])) {
                    $tolakan = array();
                    $tolakan['plu'] = $item['plu'];
                    $tolakan['pesan'] = "Tidak ada harga dari KLIK IGR.";
                    array_push($PLUtolak, $tolakan);

                    $totalItem = $totalItem - 1;
                    continue;
                }

                /** SET QTY **/
                $item['qty'] = $item['qty'] * $item['frac'];
                
                /** SET HARGA WEB **/
                $item['hargaWeb'] = round($item['hargaWeb'] / $item['frac'], 2);
                
                /** HARGA SESUAI JSON **/
                $item['hargaProdMast'] = $item['hargaWeb'];
                $item['hargaFix'] = $item['hargaWeb'];
                $item['diskon'] = round($item['diskon'] / $item['frac'], 2);
                $item['cashback'] = 0;
                $item["kodePromosi"] = "";

                /** PENENTUAN HARGA BARANG KENA PAJAK ATAU BUKAN**/
                if ($flagbkp == 'YY') {
                    $item['dpp'] = round($item['hargaFix'] / $ppnrate, 2);
                    $item['ppn'] = $item['hargaFix'] - $item['dpp'];
					$tempHarga = (($item['hargaWebNoFrac'] * $item['qtyNoFrac']) - ($item['diskon'] * $item['qty']));
					
                    $totalHargaKnaPajak += $tempHarga;
					$dppHargaKnaPajak += round($tempHarga / $ppnrate, 3);
					$ppnHargaKnaPajak += ($tempHarga - round($tempHarga / $ppnrate, 3));

                } else {
                    $item['dpp'] = $item['hargaFix'];
                    $item['ppn'] = 0;

                    $totalHargaTnpPajak += (($item['hargaWebNoFrac'] * $item['qtyNoFrac']) - ($item['diskon'] * $item['qty']));
                }

                /** HITUNG TOTAL DISKON DAN CASHBACK **/
                $totalDiskon += $item['diskonFix'];
                $totalCashback += $item['cashback'];

                /** DATA INPUT TO TBTR_OBI_D **/
                $iObiD['obi_tgltrans'] = $tglCarbon;
                $iObiD['obi_notrans'] = $noTrans;
                $iObiD['obi_prdcd'] = $item['plu'];
                $iObiD['obi_hargasatuan'] = $item['dpp'];
                $iObiD['obi_qtyorder'] = $item['qty'];
                $iObiD['obi_qtyrealisasi'] = 0;
                $iObiD['obi_ppn'] = $item['ppn'];
                $iObiD['obi_diskon'] = $item['diskon'];
                $iObiD['obi_hpp'] = 0;
                $iObiD['obi_kodealamat'] = '000';
                $iObiD['obi_cashback'] = $item['cashback'];
                $iObiD['obi_kd_promosi'] = $item['kodePromosi'];
				if ($flagSPI > 0) {
					// $iObiD['obi_hargaweb'] = $item['hargaWebNoFrac'] * $item['fracSPI'];
					$iObiD['obi_hargaweb'] = $item['hargaWebNoFrac'];
				} else {
					$iObiD['obi_hargaweb'] = $item['hargaWebNoFrac'];
				}
				$iObiD['obi_panjang'] = $item['panjang'];
				$iObiD['obi_lebar'] = $item['lebar'];
				$iObiD['obi_tinggi'] = $item['tinggi'];
				$iObiD['obi_berat'] = $item['berat'];
                array_push($InputToD, $iObiD);

                /** DATA INPUT TO TBHISTORY_OBI_D **/
                $iHisD['obi_nopb'] = $noPB;
                $iHisD['obi_tglpb'] = $tglCarbon;
                $iHisD['obi_tgltrans'] = $tglCarbon;
                $iHisD['obi_notrans'] = $noTrans;
                $iHisD['obi_seq'] = $i;
                $iHisD['obi_prdcd'] = $item['plu'];
                $iHisD['obi_frac'] = $item['frac'];
                $iHisD['obi_minjual'] = $item['minJual'];
                $iHisD['obi_hargasatuan'] = $item['hargaFix'];
                $iHisD['obi_qtyorder'] = $item['qty'];
                $iHisD['obi_qtyreal'] = 0;
                $iHisD['obi_kodealamat'] = "000";
                $iHisD['obi_hargaweb'] = $item['hargaWebNoFrac'];
				$iHisD['obi_panjang'] = $item['panjang'];
				$iHisD['obi_lebar'] = $item['lebar'];
				$iHisD['obi_tinggi'] = $item['tinggi'];
				$iHisD['obi_berat'] = $item['berat'];
                array_push($InputToHisD, $iHisD);
                $i += 1;
            }
            /**           END          **/

            /** GET DATA KUPON **/
            if (!empty($kupons)) {
                foreach ($kupons as $row) {
                    $iKPN = array();
                    $iKPN['kode_igr'] = $kdCabang;
                    $iKPN['kode_member'] = $member;
                    $iKPN['no_pb'] = $noPB;
                    $iKPN['no_trans'] = $noTrans;
                    $iKPN['tgl_trans'] = $tglCarbon;
                    $iKPN['kode_kupon'] = $row->kode;
                    $iKPN['nama_kupon'] = $row->kode;
                    $iKPN['nilai_kupon'] = $row->nilai;
                    $iKPN['create_by'] = "API";
                    $iKPN['create_dt'] = $tglCarbon;
                    array_push($InputToKPN, $iKPN);
                }
            }
            /**           END          **/

            /** GET DATA RPOMO **/
			if (!empty($promos)) {
                foreach ($promos as $row) {
                    $iPRO = array();
                    $iPRO['kode_igr'] = $kdCabang;
                    $iPRO['kode_member'] = $member;
                    $iPRO['no_pb'] = $noPB;
                    $iPRO['no_trans'] = $noTrans;
                    $iPRO['tgl_trans'] = $tglCarbon;
                    $iPRO['kode_promo'] = $row->promo_code;
                    $iPRO['id_tipe'] = $row->type;
                    $iPRO['tipe_promo'] = $row->promo_type;
                    if ($row->promo_type == "CASHBACK") {
                        $iPRO['cashback_order'] = $row->reward;
                        $iPRO['gift_order'] = "";
                    } else {
                        $iPRO['cashback_order'] = 0;
                        $iPRO['gift_order'] = $row->reward;
                    }
                    if ($row->type == "0") {
                        $iPRO['prdcd'] = $row->promo_prdcd;
                    } else {
                        $iPRO['prdcd'] = "";
                    }
                    $iPRO['kelipatan'] = $row->qty;
                    $iPRO['reward_per_promo'] = $row->reward_per_promo;
                    $iPRO['reward_nominal'] = $row->reward_nominal;
                    $iPRO['create_by'] = "API";
                    $iPRO['create_dt'] = $tglCarbon;
                    /*
                    if ($row->promo_type == "CASHBACK" && $row->type == "1") {
                        if (strlen($row->promo_prdcd) > 0) {
                            $tempPLU = explode('|', $row->promo_prdcd);
                            foreach ($tempPLU as $plu) {
                                $iPROPLU = array();
                                $iPROPLU['kode_igr'] = $kdCabang;
                                $iPROPLU['kode_member'] = $member;
                                $iPROPLU['no_pb'] = $noPB;
                                $iPROPLU['no_trans'] = $noTrans;
                                $iPROPLU['tgl_trans'] = $tglCarbon;
                                $iPROPLU['kode_promo'] = $row->promo_code;
                                $iPROPLU['prdcd'] = $plu;
                                $iPROPLU['create_by'] = "API";
                                $iPROPLU['create_dt'] = $tglCarbon;
                                array_push($InputToPROPLU, $iPROPLU);
                            }
                        }
                    }
                    */
                    array_push($InputToPRO, $iPRO);
                }
            }
            /**           END          **/

            /** CEK SUDAH ADA ALAMAT MM **/
            $cekAMM = DB::connection($con)->table('tbtr_alamat_mm')
                ->where('amm_kodemember', '=', $member)
                ->where('amm_nopb', '=', $noPB)
                ->where('TO_CHAR(amm_tglpb,\'dd-MON-yy\')', '=', $tglNow)
                ->count();
            //BILA BELUM ADA, INSERT KE TBTR_ALAMAT_MM
            if ($cekAMM == 0) {
                $iAMM['amm_kodeigr'] = $kdCabang;
                $iAMM['amm_kodemember'] = $member;
                $iAMM['amm_nopb'] = $noPB;
                $iAMM['amm_tglpb'] = $tglCarbon;
                $iAMM['amm_notrans'] = $noTrans;
                $iAMM['amm_namapenerima'] = $namaPenerima;
                $iAMM['amm_namaalamat'] = $alamat;
                $iAMM['amm_email'] = $email;
                $iAMM['amm_hp'] = $noHP;
				$iAMM['amm_nomorpenerima'] = $noPenerima;
                $iAMM['amm_create_by'] = "API";
                $iAMM['amm_create_dt'] = $tglCarbon;
                array_push($InputToAMM, $iAMM);
            }

            if (strtoupper($kodeWeb) == "CORP" || strtoupper($kodeWeb) == "WEBMM" || strtoupper($kodeWeb) == "TMI" || $member != "280676") {
                if ($namaWP == "" || $noWP == "" || $alamatWP == "") {
                    $getNWPW = DB::connection($con)->table('tbmaster_customer')
                        ->select(DB::raw(
                            "cus_namamember nama,
                            coalesce(cus_npwp, '000000000000000') npwp,
                            CASE WHEN pwp_alamat IS NOT NULL
                                THEN NVL(PWP_ALAMAT, ' ') || ' ' || NVL(PWP_KELURAHAN, ' ') || ' ' || NVL(PWP_KOTA, ' ') || ' ' || NVL(PWP_KODEPOS, ' ')
                                ELSE NVL(CUS_ALAMATMEMBER1, ' ') || ' ' || NVL(CUS_ALAMATMEMBER4, ' ') || ' ' ||NVL(CUS_ALAMATMEMBER2, ' ') || ' ' || NVL(CUS_ALAMATMEMBER3, ' ')
                            END alamat"
                        ))
                        ->leftJoin('tbmaster_npwp', function ($join) {
                            $join->on('pwp_kodemember', '=', 'cus_kodemember');
                        })
                        ->whereRaw('NVL(CUS_FLAGPKP,\'T\') = \'Y\'')
                        ->whereRaw('cus_kodeigr = \'' . $kdCabang . '\'')
                        ->where('cus_kodemember', '=', $member)
                        ->first();

                    if (!empty($getNWPW)) {
                        $namaWP = $getNWPW->nama;
                        $noWP = $getNWPW->npwp;
                        $alamatWP = $getNWPW->alamat;
                    }
                }
            }

            /** CEK SUDAH ADA PAJAK KIGR **/
            if ($namaWP != "" && $noWP != "" && $alamatWP != "") {
                $cekPKI = DB::connection($con)->table('pajak_kigr')
                    ->where('pki_kodemember', '=', $member)
                    ->where('pki_nopb', '=', $noPB )
                    ->count();
                //BILA BELUM ADA, INSERT KE PAJAK_KIGR
                if ($cekPKI == 0) {
                    $iPKI['pki_kodeigr'] = $kdCabang;
                    $iPKI['pki_kodemember'] = $member;
                    $iPKI['pki_nopb'] = $noPB;
                    $iPKI['pki_tglpb'] = $tglCarbon;
                    $iPKI['pki_tgltrans'] = $tglCarbon;
                    $iPKI['pki_notrans'] = $noTrans;
                    $iPKI['pki_nama'] = $namaWP;
                    $iPKI['pki_npwp'] = $noWP;
                    $iPKI['pki_alamat'] = $alamatWP;
                    $iPKI['pki_create_by'] = "API";
                    $iPKI['pki_create_dt'] = $tglCarbon;
                    array_push($InputToPKI, $iPKI);
                }
            }
			
			/** INSERT PAYMENT_KLIKIGR - BUKAN SALDO KLIKINDOG **/
            if (($flagBayar == 'Y' || $tipeBayar == 'COD') && $payVirtual > 0 ) {
                $cekPAY = DB::connection($con)->table('payment_klikigr')
                    ->where('kode_member', '=', $member)
                    ->where('no_pb', '=', $noPB )
					->where('tipe_bayar', '<>', 'SALDO')
					->where('tipe_bayar', '<>', 'POIN')
                    ->count();
                //BILA BELUM ADA, INSERT KE PAYMENT_KLIKIGR
                if ($cekPAY == 0) {
                    $iPAY = array();
                    $iPAY['kode_igr'] = $kdCabang;
                    $iPAY['kode_member'] = $member;
                    $iPAY['no_pb'] = $noPB;
                    $iPAY['no_trans'] = $noTrans;
                    $iPAY['tgl_trans'] = $tglCarbon;
                    $iPAY['id_bayar'] = $idBayar;
                    $iPAY['tipe_bayar'] = $tipeBayar;
                    $iPAY['no_reference'] = $noReference;
                    $iPAY['no_reference_partner'] = $noReferencePartner;
                    $iPAY['payment_code'] = $paymentCode;
                    $iPAY['total'] = $payVirtual; // $ttlBayar;
                    $iPAY['ongkir'] = $ongkir;
                    $iPAY['admin_fee'] = $adminFee;
                    $iPAY['pot_ongkir'] = $potOngkir;
                    $iPAY['tgl_bayar'] = $tglBayar;
					$iPAY['payment_saldo'] = 0;
                    $iPAY['payment_poin'] = 0;
			        $iPAY['payment_virtual'] = $payVirtual;
                    $iPAY['create_by'] = "API";
                    $iPAY['create_dt'] = $tglCarbon;
                    array_push($InputToPAY, $iPAY);
					
					$ongkir = 0;
					$adminFee = 0;
					$potOngkir = 0;
                }
            }
			
			/** INSERT PAYMENT_KLIKIGR - SALDO KLIKINDOG **/
            if ($flagBayar == 'Y' && $paySaldo > 0) {
                $cekPAY = DB::connection($con)->table('payment_klikigr')
                    ->where('kode_member', '=', $member)
                    ->where('no_pb', '=', $noPB )
					->where('tipe_bayar', '=', 'SALDO')
                    ->count();
                if ($cekPAY == 0) {
                    $iPAY = array();
                    $iPAY['kode_igr'] = $kdCabang;
                    $iPAY['kode_member'] = $member;
                    $iPAY['no_pb'] = $noPB;
                    $iPAY['no_trans'] = $noTrans;
                    $iPAY['tgl_trans'] = $tglCarbon;
                    $iPAY['id_bayar'] = '99';
                    $iPAY['tipe_bayar'] = 'SALDO';
                    $iPAY['no_reference'] = '';
                    $iPAY['no_reference_partner'] = '';
                    $iPAY['payment_code'] = '';
                    $iPAY['total'] = $paySaldo;
                    $iPAY['ongkir'] = $ongkir;
                    $iPAY['admin_fee'] = $adminFee;
                    $iPAY['pot_ongkir'] = $potOngkir;
                    $iPAY['tgl_bayar'] = $tglBayar;
					$iPAY['payment_saldo'] = $paySaldo;
                    $iPAY['payment_poin'] = 0;
			        $iPAY['payment_virtual'] = 0;
                    $iPAY['create_by'] = "API";
                    $iPAY['create_dt'] = $tglCarbon;
                    array_push($InputToPAY, $iPAY);
					
					$ongkir = 0;
					$adminFee = 0;
					$potOngkir = 0;
                }
            }
			
			/** INSERT PAYMENT_KLIKIGR - BUKAN SALDO KLIKINDOG (POINT)**/
            if ($flagBayar == 'Y' && $payPoint > 0) {
                $cekPAY = DB::connection($con)->table('payment_klikigr')
                    ->where('kode_member', '=', $member)
                    ->where('no_pb', '=', $noPB )
					->where('tipe_bayar', '=', 'POIN')
                    ->count();
                if ($cekPAY == 0) {
                    $iPAY = array();
                    $iPAY['kode_igr'] = $kdCabang;
                    $iPAY['kode_member'] = $member;
                    $iPAY['no_pb'] = $noPB;
                    $iPAY['no_trans'] = $noTrans;
                    $iPAY['tgl_trans'] = $tglCarbon;
                    $iPAY['id_bayar'] = '98';
                    $iPAY['tipe_bayar'] = 'POIN';
                    $iPAY['no_reference'] = '';
                    $iPAY['no_reference_partner'] = '';
                    $iPAY['payment_code'] = '';
                    $iPAY['total'] = $payPoint;
                    $iPAY['ongkir'] = $ongkir;
                    $iPAY['admin_fee'] = $adminFee;
                    $iPAY['pot_ongkir'] = $potOngkir;
                    $iPAY['tgl_bayar'] = $tglBayar;
					$iPAY['payment_saldo'] = 0;
                    $iPAY['payment_poin'] = $payPoint;
			        $iPAY['payment_virtual'] = 0;
                    $iPAY['create_by'] = "API";
                    $iPAY['create_dt'] = $tglCarbon;
                    array_push($InputToPAY, $iPAY);
                }
            }

            /** SET DPP DAN PPN HARGA KENA PAJAK **/
            // $dppHargaKnaPajak = round($totalHargaKnaPajak / 1.1, 2);
            // $ppnHargaKnaPajak = round($dppHargaKnaPajak * 0.1, 2);

            //$dppHargaKnaPajak = round($dppHargaKnaPajak);
			//$ppnHargaKnaPajak = round($totalHargaKnaPajak - $dppHargaKnaPajak);

  			$tempDPP = intval(substr($dppHargaKnaPajak, -3));
			if ($tempDPP >= 500) {
				$dppHargaKnaPajak = ceil($dppHargaKnaPajak);
			} else {
				$dppHargaKnaPajak = floor($dppHargaKnaPajak);
			}
			
			$tempPPN = intval(substr($totalHargaKnaPajak - $dppHargaKnaPajak, -3));
			if ($tempPPN >= 500) {
				$ppnHargaKnaPajak = ceil($totalHargaKnaPajak - $dppHargaKnaPajak);
			} else {
				$ppnHargaKnaPajak = floor($totalHargaKnaPajak - $dppHargaKnaPajak);
			}

            /** DATA INPUT TO TBTR_OBI_H **/
            $iObiH['obi_kodeigr'] = $kdCabang;
            $iObiH['obi_nopb'] = $noPB;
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
            $iObiH['obi_freeongkir'] = $freeKirim;
            $iObiH['obi_ekspedisi'] = $ongkirH;
            $iObiH['obi_kdekspedisi'] = $ekspedisi;
            $iObiH['obi_flagbayar'] = $flagBayar;
            $iObiH['obi_tipebayar'] = $tipeBayar;
            $iObiH['obi_jrkekspedisi'] = str_replace(",", ".", $jarak);
            $iObiH['obi_createby'] = "API";
            $iObiH['obi_createdt'] = $tglJam;
            $iObiH['obi_nopo'] = $noPO;
            $iObiH['obi_attribute2'] = $kodeWeb;

            // PERHITUNGAN HARI KERJA
			$hariKerja = 3;
            if (date('H') >= '15' || $flagSPI > 0) {
                $hariKerja = 4;
            }			
			$penambahanHari = 0;
			while ($hariKerja > 0) {
				$penambahanHari = $penambahanHari + 1;
				
				// CHECK MINGGU
				if(date('w', strtotime(Carbon::today()->addDays($penambahanHari))) == 0) {
					$cekLibur = 1;
				} else {
					// CHECK LIBUR APA ENGGA
					$cekLibur = DB::connection($con)->table('tbmaster_harilibur')
									->where('TRUNC(lib_tgllibur)', '=', Carbon::today()->addDays($penambahanHari))
									->whereRaw('TO_CHAR(TRUNC(lib_tgllibur), \'D\') <> \'1\'')
									->count();
				}
				if ($cekLibur == 0) {
					$hariKerja = $hariKerja - 1;
				}
			}

            $iObiH['obi_expireddt'] = Carbon::now()->addDays($penambahanHari);
			$iObiH['obi_shippingservice'] = $shippingService;
			$iObiH['obi_mindeliverytime'] = $minDelivery;
			$iObiH['obi_maxdeliverytime'] = $maxDelivery;
			$iObiH['obi_cod_pincode'] = $pincode;

            array_push($InputToH, $iObiH);

            /** CEK PB SUDAH ADA DI ORACLE? **/
            $cekPB = DB::connection($con)->table('tbtr_obi_h h')
                ->where('h.obi_nopb', '=', $noPB)
                ->count();

            if ($cekPB > 0) {
                $response['status'] = 1;
                $response['pesan'] = "No PB: $noPB Sudah Ada Di Database Cabang $kdCabang";

                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "SUKSES! No PB: $noPB Sudah Ada Di Database Cabang $kdCabang", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
            /**             END             **/

			DB::connection($con)->table('tbtr_obi_h')->insert($InputToH);
            DB::connection($con)->table('tbtr_alamat_mm')->insert($InputToAMM);
            DB::connection($con)->table('pajak_kigr')->insert($InputToPKI);
            DB::connection($con)->table('payment_klikigr')->insert($InputToPAY);
            DB::connection($con)->table('kupon_klikigr')->insert($InputToKPN);
            DB::connection($con)->table('promo_klikigr')->insert($InputToPRO);
            DB::connection($con)->table('promo_klikigr_plu')->insert($InputToPROPLU);
            DB::connection($con)->table('tbhistory_obi_d')->insert($InputToHisD);
            DB::connection($con)->table('tbtr_obi_d')->insert($InputToD);
			
            $response['status'] = 1;
            $response['pesan'] = "SUKSES!";
            
            DB::commit();
            
            $jamTerimaPB = Carbon::now();
            
            $this->insertLogs($request, 'uploadPB', "SUKSES!", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);

            return response()->json($response);
        }
        catch (\Exception $e){
            DB::rollback();
			
			$response['status'] = 0;
            $response['pesan'] = "GAGAL Cabang ". $kdCabang . " - " . $noPB ."!";
            $response['error'] = $e;

            DB::beginTransaction();
            $this->insertLogs($request, 'uploadPB', "GAGAL ". $noPB ."! " . $e->getMessage(), $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
            DB::commit();
			
			// SEND TO TELE
			$word = $e->getMessage();
			$word = strtoupper($word);
			if (!strpos($word, 'UNIQUE CONSTRAINT')) {
				$url = config('global_var.url_tele');
				$postData["message"] = "Kendala Pengiriman PB " . $noPB ." ke Cabang ". $kdCabang . ".";
				
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_HTTPHEADER, array(
					'Content-Type: application/x-www-form-urlencoded'
				));
				curl_setopt($ch, CURLOPT_TIMEOUT, 10);
				curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
				curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

				//execute post
				$result = curl_exec($ch);
				
				//close connection
				curl_close($ch);
			}
			
			return response()->json($response);
        }
    }

	public function uploadPB_Postgre(Request $request, $pushManual = 0){
		DB::beginTransaction();
		
		$jamSendPB = Carbon::now();
		$jamTerimaPB = NULL;

        try {
            /** DECODE PARAMETER JSON **/
            $order = json_decode($request->order);
            $kupons = json_decode($request->kupon);
            $promos = json_decode($request->promo);
			
			/** VARIABLE **/
            $kdCabang = $request->kdCabang;
			$noPB = $request->noPB;
			$flagSPI = 0;
			
			/** CHECK PENDING **/
			$cekPending = DB::connection('api_igr')->table(config('global_var.pb_pending'))
							 ->where('kode_igr', '=', $kdCabang)
							 ->whereRaw('flag = 1')
							 ->whereRaw('mulai_pending < now()')
							 ->whereRaw('selesai_pending > now()')
							 ->count();
			if($cekPending > 0) {
				$response['status'] = 0;
				$response['pesan'] = "GAGAL! PB " . $kdCabang . " Dipending";
				DB::rollback();

				DB::beginTransaction();
				$this->insertLogs($request, 'uploadPB', "GAGAL! PB " . $kdCabang . " dipending", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
				DB::commit();
				
				return response()->json($response);
			}

            $splitAnggota = explode('/', $request->noAnggota);
            $member = $splitAnggota[0];
            $member = strtoupper($member);
            $noTrans = "";
            
            $noPO = substr($request->noPO, 0, 20);
            $alamat = $request->Alamat;
            $freeKirim = $request->freeKirim;
            $namaPenerima = $request->namaPenerima;
            $namaWP = $request->namaWP;
            $noWP = $request->noWP;
            $alamatWP = $request->alamatWP;

            $splitJarak = explode(' ', $request->jarak);
            $jarak = $splitJarak[0];

            $tglCarbon = Carbon::today();
			$tglNow = strtoupper(Carbon::now()->format('d-M-y'));
			$tglJam = Carbon::now();
            $noHP = $request->noHp;
            $email = $request->email;
			$noPenerima = $request->nomorPenerima;
			
			$zona = 0;
			$ongkirH = $request->ongkir;
            $ongkir = $request->ongkir; 
            $ekspedisi = $request->ekspedisi;

            $flagBayar = $request->flagBayar;
            $idBayar = $request->idBayar;
            $tipeBayar = $request->tipeBayar;
            $tempTglBayar = $request->tglBayar; 
			if ($tempTglBayar != "") {
                $tglBayar = Carbon::createFromFormat('Y-m-d H:i:s', $tempTglBayar);    
            }
            else {
                $tglBayar = "";
            }
            
            $noReference = $request->noReference;
            $noReferencePartner = $request->noReferencePartner;
            $paymentCode  = $request->paymentCode;
            $ttlBayar = $request->ttlBayar;
            $adminFee = $request->adminFee;
            $potOngkir = $request->potOngkir; 
			
			$paySaldo = $request->pembayaran_saldo == '' ? 0 : $request->pembayaran_saldo;
			$payPoint = $request->pembayaran_poin == '' ? 0 : $request->pembayaran_poin;
			$payVirtual = $request->pembayaran_virtual == '' ? 0 : $request->pembayaran_virtual;
			if($payVirtual == 0) {
				$payVirtual = $ttlBayar;
			}
			$payVirtual = $ttlBayar - $payPoint - $paySaldo;
			
			$pincode = $request->cod_pincode;
			
			$con = $this->getPGConnection($kdCabang);
			
			if($kdCabang == ''){
				$response['status'] = 0;
				$response['pesan'] = "kdCabang Kosong!";
				DB::rollback();

				DB::beginTransaction();
				$this->insertLogs($request, 'uploadPB', "kdCabang Kosong!", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
				DB::commit();
				
				return response()->json($response);
			}
			
			//** FLAG SPI
			$flagIGR = 0;
			$flagSPI = DB::connection($con)->table('tbmaster_perusahaan')
                ->whereRaw('UPPER(prs_singkatancabang) LIKE \'SPI%\'')
                ->count();
				
			if ($flagSPI > 0) {
				$flagIGR = 0;
				$flagIGR = DB::connection($con)->table('tbmaster_spi')
							->whereRaw('UPPER(COALESCE(spi_flaghh,\'HD\')) = \'H\' OR UPPER(COALESCE(spi_flaghh,\'HD\')) = \'HH\'')
							->count();
				$shippingService = '';
				$minDelivery = '';
				$maxDelivery = '';
			} else {
				$flagIGR = 1;
				$shippingService = $request->shippingservices; 
				$minDelivery = '';
				$tempMinDelivery = $request->mindeliverytime; 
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
				$tempMaxDelivery = $request->maxdeliverytime; 
				if ($tempMaxDelivery != '') {
					$maxDelivery = Carbon::createFromFormat('Y-m-d H:i:s', $tempMaxDelivery);    
				}
			}
			
			//m = number of month       //y = 2 digit year
            //M = name of month         //Y = 4 digit year
            $arrItem = array();
			if (empty($order)) {
                $response['status'] = 0;
                $response['pesan'] = "Item Yang Diorder Kosong.";
                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "Item Yang Diorder Kosong.", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
			
            foreach ($order as $row) {
                $item = array();
                //Data Dari WEB
                $item['plu'] = $row->PLU;
                $item['satuan'] = $row->unit;
                $item['hargaWeb'] = ROUND(($row->subtotal + $row->disc) / $row->qty, 3); // $row->harga;
                $item['hargaWebNoFrac'] = ROUND(($row->subtotal + $row->disc) / $row->qty, 3); // $row->harga;
                $item['qty'] = $row->qty;
                $item['qtyNoFrac'] = $row->qty;

                //-----------------
                //Data dari ORACLE
                $item['hargaProdMast'] = 0; //Dari Oracle
                $item['diskon'] = $row->disc / $row->qty; //Promo MD
                $item['diskonFix'] = $row->disc; //Promo MD
                $item['cashback'] = 0; // Promo MKT
                $item['kodePromosi'] = "";

                $item['satuanJual'] = substr($row->PLU, -1); //Satuan Jual (Digit terakhir PLU)
                $item['frac'] = 1; // Fraction ProdMast
                $item['minJual'] = 1; // minJual ProdMast
                //-----------------
                $item['hargaFix'] = 0; //Harga Fix tanpa adanya selisih
				
				if ($flagSPI > 0) {
					$item['panjang'] = $row->panjang;
					$item['lebar'] = $row->lebar;
					$item['tinggi'] = $row->tinggi;
					$item['berat'] = $row->berat;
				} else {
					$item['panjang'] = 0;
					$item['lebar'] = 0;
					$item['tinggi'] = 0;
					$item['berat'] = 0;
				}

                if (in_array($item, $arrItem)){
                    continue;
                }
                array_push($arrItem, $item);
            }

            $kodeWeb = "KlikIGR";
            $totalItem = count($order);
            $totalDiskon = 0;
            $totalCashback = 0;
            $totalHargaTnpPajak = 0;
            $totalHargaKnaPajak = 0;
            $dppHargaKnaPajak = 0;
            $ppnHargaKnaPajak = 0;
			
			$response = array();
            $PLUtolak = array(); //Array Berisikan PLU-plu yang ditolak
            $PLUselisih = array(); //Array Berisikan PLU-plu yang harganya selisih
            $InputToSelisih = array(); //Array Berisikan Data Yang akan masuk ke Table TBHISTORY_SELISIH_KIGR
            $InputToD = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_OBI_D
            $InputToHisD = array(); //Array Berisikan Data Yang akan masuk ke Table TBHISTORY_OBI_D
            $InputToH = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_OBI_H
            $InputToAMM = array(); //Array Berisikan Data Yang akan masuk ke Table TBTR_ALAMAT_MM
            $InputToPKI = array(); //Array Berisikan Data Yang akan masuk ke Table PAJAK_KIGR
            $InputToPAY = array(); //Array Berisikan Data Yang akan masuk ke Table PAYMENT_KLIKIGR
            $InputToKPN = array(); //Array Berisikan Data Yang akan masuk ke Table KUPON_KLIKIGR
            $InputToPRO = array(); //Array Berisikan Data Yang akan masuk ke Table PROMO_KLIKIGR
            $InputToPROPLU = array(); //Array Berisikan Data Yang akan masuk ke Table PROMO_KLIKIGR_PLU
            /**    END   **/

            /** PENENTUAN KLIK IGR / CORP **/
            $cekCor = explode('/', $request->noPB);
            if (strtoupper($cekCor[1]) == "COR") {
                $kodeWeb = "Corp";
            } elseif (strtoupper($cekCor[1]) == "OMM"){
                $kodeWeb = "WebMM";
            } elseif (strtoupper($cekCor[1]) == "SPI"){
                $kodeWeb = "SPI";
			} elseif (strtoupper($cekCor[1]) == "500"){
				$kodeWeb = "PT.500";
            }else {
                $kodeWeb = "KlikIGR";
            }
            /**            END            **/
			
			if ($kodeWeb == "SPI") {
				$flagSPI = 1;
			}
			
			/** CEK MEMBER ADA DI ORACLE? **/
			$cekMember = DB::connection($con)->table('tbmaster_customer')
                ->whereRaw("UPPER(cus_kodemember) = '" . $member . "'")
                ->count();
				
			if ($cekMember == 0) {
                $response['status'] = 0;
                $response['pesan'] = "Member: $member Tidak Terdaftar di Database Cabang $kdCabang.";
                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "GAGAL! Member: $member Tidak Terdaftar di Database Cabang $kdCabang.", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
            /**             END           **/

            /** CEK PB SUDAH ADA DI ORACLE? **/
            $cekPB = DB::connection($con)->table('tbtr_obi_h as h')
                ->where('h.obi_nopb', '=', $noPB)
                ->whereRaw("UPPER(h.obi_kdMember) = '" . $member . "'")
                ->count();

            if ($cekPB > 0) {
                $response['status'] = 1;
                $response['pesan'] = "No PB: $noPB Oleh Member: $member Sudah Ada Di Database Cabang $kdCabang";

                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "SUKSES! No PB: $noPB Oleh Member: $member Sudah Ada Di Database Cabang $kdCabang", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
            /**             END             **/
			
			
            /** GET TGL ORACLE **/
            $getTgl = DB::connection($con)->select(DB::raw('SELECT current_date as tglnow'));
			$tglCarbon = $getTgl[0]->tglnow;
			$tglNow = $getTgl[0]->tglnow;
            /**      END      **/

            /** CREATE NO TRANSAKSI **/
            //$getNoTrans = DB::connection($con)->select(DB::raw("SELECT nextval('seq_klikigr') as seq"));
			//$noTrans = $getNoTrans[0]->seq;
			//$noTrans = str_pad($noTrans, 5, "0", STR_PAD_LEFT);
			
			$noTrans = DB::connection($con)->table('tbtr_obi_h')
			    ->whereRaw('DATE(obi_tgltrans) = CURRENT_DATE')
			    ->count();
            $noTrans = $noTrans + 1;
            $noTrans = str_pad($noTrans, 5, "0", STR_PAD_LEFT);
            /**         END         **/
			
            $i = 1;
            /** MELENGKAPI DATA BARANG **/
            foreach ($arrItem as $item) {
                /** GET PLU **/
				$query = DB::connection($con)->table('tbmaster_prodmast')
                    ->select(DB::raw('coalesce(prd_frac,1) as "frac", 
                                      coalesce(prd_minjual,1) as "minjual", 
                                      coalesce(prd_flagbkp1,\'N\') || coalesce(prd_flagbkp2,\'N\') as "flagbkp",
									  coalesce(UPPER(prd_unit), \'PCS\') as "unit",
									  (coalesce(prd_ppn,0) / 100) as ppnrate'
                                    )
                            )
                    ->where('prd_kodeigr', '=', $kdCabang)
                    ->where('prd_prdcd', '=', $item['plu'])
					->first();
				
                if (empty($query)) {
                    $tolakan = array();
                    $tolakan['plu'] = $item['plu'];
                    $tolakan['pesan'] = "PLU tidak ada di PRODMAST.";
                    array_push($PLUtolak, $tolakan);

                    $totalItem = $totalItem - 1;
                    continue;
                }
				
				$item['frac'] = $query->frac;
				$item['fracSPI'] = $query->frac;
				//if ($flagSPI > 0) {
				//	$item['frac'] = 1;
				//}
				
				if ($query->unit == 'KG' && $item['frac'] == 1000) {
					$item['frac'] = 1;
				}
				
                $item['minJual'] = $query->minjual;
                $flagbkp = $query->flagbkp;
				$ppnrate = 1 + ($query->ppnrate);
				
                /** CEK JUMLAH PESANAN**/
                if (empty($item['qty'])) {
                    $tolakan = array();
                    $tolakan['plu'] = $item['plu'];
                    $tolakan['pesan'] = "Tidak ada jumlah pesanan.";
                    array_push($PLUtolak, $tolakan);

                    $totalItem = $totalItem - 1;
                    continue;
                }

                /** CEK HARGA WEB**/
                if (empty($item['hargaWeb'])) {
                    $tolakan = array();
                    $tolakan['plu'] = $item['plu'];
                    $tolakan['pesan'] = "Tidak ada harga dari KLIK IGR.";
                    array_push($PLUtolak, $tolakan);

                    $totalItem = $totalItem - 1;
                    continue;
                }

                /** SET QTY **/
                $item['qty'] = $item['qty'] * $item['frac'];
                
                /** SET HARGA WEB **/
                $item['hargaWeb'] = round($item['hargaWeb'] / $item['frac'], 2);
                
                /** HARGA SESUAI JSON **/
                $item['hargaProdMast'] = $item['hargaWeb'];
                $item['hargaFix'] = $item['hargaWeb'];
                $item['diskon'] = round($item['diskon'] / $item['frac'], 2);
                $item['cashback'] = 0;
                $item["kodePromosi"] = "";

                /** PENENTUAN HARGA BARANG KENA PAJAK ATAU BUKAN**/
                if ($flagbkp == 'YY') {
                    $item['dpp'] = round($item['hargaFix'] / $ppnrate, 2);
                    $item['ppn'] = $item['hargaFix'] - $item['dpp'];
					$tempHarga = (($item['hargaWebNoFrac'] * $item['qtyNoFrac']) - ($item['diskon'] * $item['qty']));
					
                    $totalHargaKnaPajak += $tempHarga;
					$dppHargaKnaPajak += round($tempHarga / $ppnrate, 3);
					$ppnHargaKnaPajak += ($tempHarga - round($tempHarga / $ppnrate, 3));
				} else {
                    $item['dpp'] = $item['hargaFix'];
                    $item['ppn'] = 0;

                    $totalHargaTnpPajak += (($item['hargaWebNoFrac'] * $item['qtyNoFrac']) - ($item['diskon'] * $item['qty']));
                }

                /** HITUNG TOTAL DISKON DAN CASHBACK **/
                $totalDiskon += $item['diskonFix'];
                $totalCashback += $item['cashback'];

                /** DATA INPUT TO TBTR_OBI_D **/
                $iObiD['obi_tgltrans'] = $tglCarbon;
                $iObiD['obi_notrans'] = $noTrans;
                $iObiD['obi_prdcd'] = $item['plu'];
                $iObiD['obi_hargasatuan'] = $item['dpp'];
                $iObiD['obi_qtyorder'] = $item['qty'];
                $iObiD['obi_qtyrealisasi'] = 0;
                $iObiD['obi_ppn'] = $item['ppn'];
                $iObiD['obi_diskon'] = $item['diskon'];
                $iObiD['obi_hpp'] = 0;
                $iObiD['obi_kodealamat'] = '000';
                $iObiD['obi_cashback'] = $item['cashback'];
                $iObiD['obi_kd_promosi'] = $item['kodePromosi'];
				if ($flagSPI > 0) {
					//$iObiD['obi_hargaweb'] = $item['hargaWebNoFrac'] * $item['fracSPI'];
					$iObiD['obi_hargaweb'] = $item['hargaWebNoFrac'];
				} else {
					$iObiD['obi_hargaweb'] = $item['hargaWebNoFrac'];
				}
				$iObiD['obi_panjang'] = $item['panjang'];
				$iObiD['obi_lebar'] = $item['lebar'];
				$iObiD['obi_tinggi'] = $item['tinggi'];
				$iObiD['obi_berat'] = $item['berat'];
                array_push($InputToD, $iObiD);

                /** DATA INPUT TO TBHISTORY_OBI_D **/
                $iHisD['obi_nopb'] = $noPB;
                $iHisD['obi_tglpb'] = $tglCarbon;
                $iHisD['obi_tgltrans'] = $tglCarbon;
                $iHisD['obi_notrans'] = $noTrans;
                $iHisD['obi_seq'] = $i;
                $iHisD['obi_prdcd'] = $item['plu'];
                $iHisD['obi_frac'] = $item['frac'];
                $iHisD['obi_minjual'] = $item['minJual'];
                $iHisD['obi_hargasatuan'] = $item['hargaFix'];
                $iHisD['obi_qtyorder'] = $item['qty'];
                $iHisD['obi_qtyreal'] = 0;
                $iHisD['obi_kodealamat'] = "000";
                $iHisD['obi_hargaweb'] = $item['hargaWebNoFrac'];
				$iHisD['obi_panjang'] = $item['panjang'];
				$iHisD['obi_lebar'] = $item['lebar'];
				$iHisD['obi_tinggi'] = $item['tinggi'];
				$iHisD['obi_berat'] = $item['berat'];
                array_push($InputToHisD, $iHisD);
                $i += 1;
            }
            /**           END          **/

            /** GET DATA KUPON **/
			if (!empty($kupons)) {
                foreach ($kupons as $row) {
                    $iKPN = array();
                    $iKPN['kode_igr'] = $kdCabang;
                    $iKPN['kode_member'] = $member;
                    $iKPN['no_pb'] = $noPB;
                    $iKPN['no_trans'] = $noTrans;
                    $iKPN['tgl_trans'] = $tglCarbon;
                    $iKPN['kode_kupon'] = $row->kode;
                    $iKPN['nama_kupon'] = $row->kode;
                    $iKPN['nilai_kupon'] = $row->nilai;
                    $iKPN['create_by'] = "API";
                    $iKPN['create_dt'] = $tglCarbon;
                    array_push($InputToKPN, $iKPN);
                }
            }
            /**           END          **/

            /** GET DATA RPOMO **/
            if (!empty($promos)) {
                foreach ($promos as $row) {
                    $iPRO = array();
                    $iPRO['kode_igr'] = $kdCabang;
                    $iPRO['kode_member'] = $member;
                    $iPRO['no_pb'] = $noPB;
                    $iPRO['no_trans'] = $noTrans;
                    $iPRO['tgl_trans'] = $tglCarbon;
                    $iPRO['kode_promo'] = $row->promo_code;
                    $iPRO['id_tipe'] = $row->type;
                    $iPRO['tipe_promo'] = $row->promo_type;
                    if ($row->promo_type == "CASHBACK") {
                        $iPRO['cashback_order'] = $row->reward;
                        $iPRO['gift_order'] = "";
                    } else {
                        $iPRO['cashback_order'] = 0;
                        $iPRO['gift_order'] = $row->reward;
                    }
                    if ($row->type == "0") {
                        $iPRO['prdcd'] = $row->promo_prdcd;
                    } else {
                        $iPRO['prdcd'] = "";
                    }
                    $iPRO['kelipatan'] = $row->qty;
                    $iPRO['reward_per_promo'] = $row->reward_per_promo;
                    $iPRO['reward_nominal'] = $row->reward_nominal;
                    $iPRO['create_by'] = "API";
                    $iPRO['create_dt'] = $tglCarbon;
                    /*
                    if ($row->promo_type == "CASHBACK" && $row->type == "1") {
                        if (strlen($row->promo_prdcd) > 0) {
                            $tempPLU = explode('|', $row->promo_prdcd);
                            foreach ($tempPLU as $plu) {
                                $iPROPLU = array();
                                $iPROPLU['kode_igr'] = $kdCabang;
                                $iPROPLU['kode_member'] = $member;
                                $iPROPLU['no_pb'] = $noPB;
                                $iPROPLU['no_trans'] = $noTrans;
                                $iPROPLU['tgl_trans'] = $tglCarbon;
                                $iPROPLU['kode_promo'] = $row->promo_code;
                                $iPROPLU['prdcd'] = $plu;
                                $iPROPLU['create_by'] = "API";
                                $iPROPLU['create_dt'] = $tglCarbon;
                                array_push($InputToPROPLU, $iPROPLU);
                            }
                        }
                    }
                    */
                    array_push($InputToPRO, $iPRO);
                }
            }
            /**           END          **/
			
			/** CEK SUDAH ADA ALAMAT MM **/
            $cekAMM = DB::connection($con)->table('tbtr_alamat_mm')
                ->where('amm_kodemember', '=', $member)
                ->where('amm_nopb', '=', $noPB)
                ->whereRaw("TO_CHAR(amm_tglpb,'dd-MON-yy') = '" . $tglNow . "'")
                ->count();
            //BILA BELUM ADA, INSERT KE TBTR_ALAMAT_MM
            if ($cekAMM == 0) {
                $iAMM['amm_kodeigr'] = $kdCabang;
                $iAMM['amm_kodemember'] = $member;
                $iAMM['amm_nopb'] = $noPB;
                $iAMM['amm_tglpb'] = $tglCarbon;
                $iAMM['amm_notrans'] = $noTrans;
                $iAMM['amm_namapenerima'] = $namaPenerima;
                $iAMM['amm_namaalamat'] = $alamat;
                $iAMM['amm_email'] = $email;
                $iAMM['amm_hp'] = $noHP;
				// $iAMM['amm_nomorpenerima'] = $noPenerima;
                $iAMM['amm_create_by'] = "API";
                $iAMM['amm_create_dt'] = $tglCarbon;
                array_push($InputToAMM, $iAMM);
            }

            if (strtoupper($kodeWeb) == "CORP" || strtoupper($kodeWeb) == "WEBMM" || strtoupper($kodeWeb) == "TMI" || $member != "280676") {
                if ($namaWP == "" || $noWP == "" || $alamatWP == "") {
                    $getNWPW = DB::connection($con)->table('tbmaster_customer')
                        ->select(DB::raw(
                            "cus_namamember nama,
                            coalesce(cus_npwp, '000000000000000') npwp,
                            CASE WHEN pwp_alamat IS NOT NULL
                                THEN coalesce(PWP_ALAMAT, ' ') || ' ' || coalesce(PWP_KELURAHAN, ' ') || ' ' || coalesce(PWP_KOTA, ' ') || ' ' || coalesce(PWP_KODEPOS, ' ')
                                ELSE coalesce(CUS_ALAMATMEMBER1, ' ') || ' ' || coalesce(CUS_ALAMATMEMBER4, ' ') || ' ' ||coalesce(CUS_ALAMATMEMBER2, ' ') || ' ' || coalesce(CUS_ALAMATMEMBER3, ' ')
                            END alamat"
                        ))
                        ->leftJoin('tbmaster_npwp', function ($join) {
                            $join->on('pwp_kodemember', '=', 'cus_kodemember');
                        })
                        ->whereRaw('coalesce(CUS_FLAGPKP,\'T\') = \'Y\'')
                        ->whereRaw('cus_kodeigr = \'' . $kdCabang . '\'')
                        ->where('cus_kodemember', '=', $member)
                        ->first();
						
					if (!empty($getNWPW)) {
                        $namaWP = $getNWPW->nama;
						$noWP = $getNWPW->npwp;
						$alamatWP = $getNWPW->alamat;
                    }
                }
            }
			
			/** CEK SUDAH ADA PAJAK KIGR **/
            if ($namaWP != "" && $noWP != "" && $alamatWP != "") {
                $cekPKI = DB::connection($con)->table('pajak_kigr')
                    ->where('pki_kodemember', '=', $member)
                    ->where('pki_nopb', '=', $noPB )
                    ->count();
                //BILA BELUM ADA, INSERT KE PAJAK_KIGR
                if ($cekPKI == 0) {
                    $iPKI['pki_kodeigr'] = $kdCabang;
                    $iPKI['pki_kodemember'] = $member;
                    $iPKI['pki_nopb'] = $noPB;
                    $iPKI['pki_tglpb'] = $tglCarbon;
                    $iPKI['pki_tgltrans'] = $tglCarbon;
                    $iPKI['pki_notrans'] = $noTrans;
                    $iPKI['pki_nama'] = $namaWP;
                    $iPKI['pki_npwp'] = $noWP;
                    $iPKI['pki_alamat'] = $alamatWP;
                    $iPKI['pki_create_by'] = "API";
                    $iPKI['pki_create_dt'] = $tglCarbon;
                    array_push($InputToPKI, $iPKI);
                }
            }
			
			/** INSERT PAYMENT_KLIKIGR - BUKAN SALDO KLIKINDOG **/
            if (($flagBayar == 'Y' || $tipeBayar == 'COD') && $payVirtual > 0 ) {
                $cekPAY = DB::connection($con)->table('payment_klikigr')
                    ->where('kode_member', '=', $member)
                    ->where('no_pb', '=', $noPB )
					->where('tipe_bayar', '<>', 'SALDO')
					->where('tipe_bayar', '<>', 'POIN')
                    ->count();
                //BILA BELUM ADA, INSERT KE PAYMENT_KLIKIGR
                if ($cekPAY == 0) {
                    $iPAY = array();
                    $iPAY['kode_igr'] = $kdCabang;
                    $iPAY['kode_member'] = $member;
                    $iPAY['no_pb'] = $noPB;
                    $iPAY['no_trans'] = $noTrans;
                    $iPAY['tgl_trans'] = $tglCarbon;
                    $iPAY['id_bayar'] = $idBayar;
                    $iPAY['tipe_bayar'] = $tipeBayar;
                    $iPAY['no_reference'] = $noReference;
                    $iPAY['no_reference_partner'] = $noReferencePartner;
                    $iPAY['payment_code'] = $paymentCode;
                    $iPAY['total'] = $payVirtual; // $ttlBayar;
                    $iPAY['ongkir'] = $ongkir;
                    $iPAY['admin_fee'] = $adminFee;
                    $iPAY['pot_ongkir'] = $potOngkir;
                    $iPAY['tgl_bayar'] = $tglBayar;
					$iPAY['payment_saldo'] = 0;
					$iPAY['payment_poin'] = 0;
			        $iPAY['payment_virtual'] = $payVirtual;
                    $iPAY['create_by'] = "API";
                    $iPAY['create_dt'] = $tglCarbon;
                    array_push($InputToPAY, $iPAY);
					
					$ongkir = 0;
					$adminFee = 0;
					$potOngkir = 0;
                }
            }
			
			/** INSERT PAYMENT_KLIKIGR - SALDO KLIKINDOG **/
            if ($flagBayar == 'Y' && $paySaldo > 0) {
                $cekPAY = DB::connection($con)->table('payment_klikigr')
                    ->where('kode_member', '=', $member)
                    ->where('no_pb', '=', $noPB )
					->where('tipe_bayar', '=', 'SALDO')
                    ->count();
                if ($cekPAY == 0) {
                    $iPAY = array();
                    $iPAY['kode_igr'] = $kdCabang;
                    $iPAY['kode_member'] = $member;
                    $iPAY['no_pb'] = $noPB;
                    $iPAY['no_trans'] = $noTrans;
                    $iPAY['tgl_trans'] = $tglCarbon;
                    $iPAY['id_bayar'] = '999';
                    $iPAY['tipe_bayar'] = 'SALDO';
                    $iPAY['no_reference'] = '';
                    $iPAY['no_reference_partner'] = '';
                    $iPAY['payment_code'] = '';
                    $iPAY['total'] = $paySaldo;
                    $iPAY['ongkir'] = $ongkir;
                    $iPAY['admin_fee'] = $adminFee;
                    $iPAY['pot_ongkir'] = $potOngkir;
                    $iPAY['tgl_bayar'] = $tglBayar;
					$iPAY['payment_saldo'] = $paySaldo;
					$iPAY['payment_poin'] = 0;
			        $iPAY['payment_virtual'] = 0;
                    $iPAY['create_by'] = "API";
                    $iPAY['create_dt'] = $tglCarbon;
                    array_push($InputToPAY, $iPAY);
					
					$ongkir = 0;
					$adminFee = 0;
					$potOngkir = 0;
                }
            }
			
			/** INSERT PAYMENT_KLIKIGR - BUKAN SALDO KLIKINDOG (POINT)**/
            if ($flagBayar == 'Y' && $payPoint > 0) {
                $cekPAY = DB::connection($con)->table('payment_klikigr')
                    ->where('kode_member', '=', $member)
                    ->where('no_pb', '=', $noPB )
					->where('tipe_bayar', '=', 'POIN')
                    ->count();
                if ($cekPAY == 0) {
                    $iPAY = array();
                    $iPAY['kode_igr'] = $kdCabang;
                    $iPAY['kode_member'] = $member;
                    $iPAY['no_pb'] = $noPB;
                    $iPAY['no_trans'] = $noTrans;
                    $iPAY['tgl_trans'] = $tglCarbon;
                    $iPAY['id_bayar'] = '98';
                    $iPAY['tipe_bayar'] = 'POIN';
                    $iPAY['no_reference'] = '';
                    $iPAY['no_reference_partner'] = '';
                    $iPAY['payment_code'] = '';
                    $iPAY['total'] = $payPoint;
                    $iPAY['ongkir'] = $ongkir;
                    $iPAY['admin_fee'] = $adminFee;
                    $iPAY['pot_ongkir'] = $potOngkir;
                    $iPAY['tgl_bayar'] = $tglBayar;
					$iPAY['payment_saldo'] = 0;
                    $iPAY['payment_poin'] = $payPoint;
			        $iPAY['payment_virtual'] = 0;
                    $iPAY['create_by'] = "API";
                    $iPAY['create_dt'] = $tglCarbon;
                    array_push($InputToPAY, $iPAY);
                }
            }


            /** SET DPP DAN PPN HARGA KENA PAJAK **/
            // $dppHargaKnaPajak = round($totalHargaKnaPajak / 1.1, 2);
            // $ppnHargaKnaPajak = round($dppHargaKnaPajak * 0.1, 2);

            //$dppHargaKnaPajak = round($dppHargaKnaPajak);
			//$ppnHargaKnaPajak = round($totalHargaKnaPajak - $dppHargaKnaPajak);
			
  			$tempDPP = intval(substr($dppHargaKnaPajak, -3));
			if ($tempDPP >= 500) {
				$dppHargaKnaPajak = ceil($dppHargaKnaPajak);
			} else {
				$dppHargaKnaPajak = floor($dppHargaKnaPajak);
			}
			
			$tempPPN = intval(substr($totalHargaKnaPajak - $dppHargaKnaPajak, -3));
			if ($tempPPN >= 500) {
				$ppnHargaKnaPajak = ceil($totalHargaKnaPajak - $dppHargaKnaPajak);
			} else {
				$ppnHargaKnaPajak = floor($totalHargaKnaPajak - $dppHargaKnaPajak);
			}

			//dd($dppHargaKnaPajak, $ppnHargaKnaPajak);
			
            /** DATA INPUT TO TBTR_OBI_H **/
            $iObiH['obi_kodeigr'] = $kdCabang;
            $iObiH['obi_nopb'] = $noPB;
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
            $iObiH['obi_freeongkir'] = $freeKirim;
            $iObiH['obi_ekspedisi'] = $ongkirH;
            $iObiH['obi_kdekspedisi'] = $ekspedisi;
            $iObiH['obi_flagbayar'] = $flagBayar;
            $iObiH['obi_tipebayar'] = $tipeBayar;
            $iObiH['obi_jrkekspedisi'] = str_replace(",", ".", $jarak);
            $iObiH['obi_createby'] = "API";
            $iObiH['obi_createdt'] = $tglJam;
            $iObiH['obi_nopo'] = $noPO;
            $iObiH['obi_attribute2'] = $kodeWeb;

            // PERHITUNGAN HARI KERJA
			$hariKerja = 3;
			if (date('H') >= '15' || $flagSPI > 0) {
				$hariKerja = 4;
			}
			$penambahanHari = 0;
			while ($hariKerja > 0) {
				$penambahanHari = $penambahanHari + 1;
				
				// CHECK MINGGU
				if(date('w', strtotime(Carbon::today()->addDays($penambahanHari))) == 0) {
					$cekLibur = 1;
					} else {
						// CHECK LIBUR APA ENGGA
						$cekLibur = DB::connection($con)->table('tbmaster_harilibur')
										->where('lib_tgllibur', '=', Carbon::today()->addDays($penambahanHari))
										->whereRaw('TO_CHAR(DATE_TRUNC(\'DAY\',lib_tgllibur), \'D\') <> \'1\'')
										->count();
					}
					if ($cekLibur == 0) {
						$hariKerja = $hariKerja - 1;
					}
			}

            $iObiH['obi_expireddt'] = Carbon::today()->addDays($penambahanHari)->toDateString();
			$iObiH['obi_shippingservice'] = $shippingService;
			$iObiH['obi_mindeliverytime'] = $minDelivery == '' ? NULL : $minDelivery;
			$iObiH['obi_maxdeliverytime'] = $maxDelivery == '' ? NULL : $maxDelivery;
			$iObiH['obi_cod_pincode'] = $pincode;

            array_push($InputToH, $iObiH);

            /** CEK PB SUDAH ADA DI ORACLE? **/
            $cekPB = DB::connection($con)->table('tbtr_obi_h')
                ->where('obi_nopb', '=', $noPB)
                ->count();

            if ($cekPB > 0) {
                $response['status'] = 1;
                $response['pesan'] = "No PB: $noPB Sudah Ada Di Database Cabang $kdCabang";

                DB::rollback();

                DB::beginTransaction();
                $this->insertLogs($request, 'uploadPB', "SUKSES! No PB: $noPB Sudah Ada Di Database Cabang $kdCabang", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
                DB::commit();

                return response()->json($response);
            }
            /**             END             **/
			
			
			DB::connection($con)->table('tbtr_obi_h')->insert($InputToH);
            DB::connection($con)->table('tbtr_alamat_mm')->insert($InputToAMM);
            DB::connection($con)->table('pajak_kigr')->insert($InputToPKI);
            DB::connection($con)->table('payment_klikigr')->insert($InputToPAY);
            DB::connection($con)->table('kupon_klikigr')->insert($InputToKPN);
            DB::connection($con)->table('promo_klikigr')->insert($InputToPRO);
            DB::connection($con)->table('promo_klikigr_plu')->insert($InputToPROPLU);
			DB::connection($con)->table('tbhistory_obi_d')->insert($InputToHisD);
            DB::connection($con)->table('tbtr_obi_d')->insert($InputToD);
			
            $response['status'] = 1;
            $response['pesan'] = "SUKSES!";
            
            DB::commit();
            
            $jamTerimaPB = Carbon::now();
            
            $this->insertLogs($request, 'uploadPB', "SUKSES!", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);

            return response()->json($response);
        }
        catch (\Exception $e){
            DB::rollback();
            $response['status'] = 0;
            $response['pesan'] = "GAGAL Cabang ". $kdCabang . " - " . $noPB ."! ";
            $response['error'] = $e;

            DB::beginTransaction();
            $this->insertLogs($request, 'uploadPB', "GAGAL ". $noPB ."! " . $e->getMessage(), $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
            DB::commit();
			
			// SEND TO TELE
			$word = $e->getMessage();
			$word = strtoupper($word);
			if (!strpos($word, 'UNIQUE CONSTRAINT')) {
				$url = config('global_var.url_tele');
				$postData["message"] = "Kendala Pengiriman PB " . $noPB ." ke Cabang ". $kdCabang . ".";
				
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_HTTPHEADER, array(
					'Content-Type: application/x-www-form-urlencoded'
				));
				curl_setopt($ch, CURLOPT_TIMEOUT, 10);
				curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
				curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

				//execute post
				$result = curl_exec($ch);
				
				//close connection
				curl_close($ch);
			}	
			
            return response()->json($response);
        }
	}

    public function uploadPB_TMI(Request $request){
        DB::beginTransaction();
		
		$jamSendPB = Carbon::now();
		$jamTerimaPB = NULL;

        try {
			/** DECODE PARAMETER JSON **/
            $order = json_decode($request->order);
            $promosi = json_decode($request->promosi);

            /** VARIABLE **/
            $kdCabang = $request->kdCabang;

            $splitAnggota = explode('/', $request->noAnggota);
            $member = $splitAnggota[0];
            $noPB = $request->noPB;
			$noPB = str_replace('\/', '/', $noPB);

            $noPO = substr($request->noPO, 0, 20);
            $alamat = $request->Alamat;
            $freeKirim = $request->freeKirim;
            $namaPenerima = $request->namaPenerima;
            $namaWP = $request->namaWP;
            $noWP = $request->noWP;
            $alamatWP = $request->alamatWP;

            $splitJarak = explode(' ', $request->jarak);
            $jarak = $splitJarak[0];
            $adminFee = $request->adminFee;
            $ongkir = $request->ongkir;
            $potOngkir = $request->potOngkir;

            $noHP = $request->noHp;
            $email = $request->email;
            $idDevice = "";

            $tglNow = Carbon::now();

            if (strpos(strtoupper($noPB), 'TMI') !== false) {
                $idDevice = $request->idDevice;
            }

            if (empty($order)) {
                $response['status'] = 0;
                $response['pesan'] = "TIDAK ADA ITEM YANG DAPAT DIPROSES";
                DB::rollback();

                return response()->json($response);
            }

            $con = 'api_igr';
            $response = array();
            $InputToD = array(); //Array Berisikan Data Yang akan masuk ke Table PB_DETAIL
            $InputToH = array(); //Array Berisikan Data Yang akan masuk ke Table PB_HEADER
            $InputToS = array(); //Array Berisikan Data Yang akan masuk ke Table PB_STATUS
            $InputToP = array(); //Array Berisikan Data Yang akan masuk ke Table PB_PROMO

            foreach ($order as $row) {
                $iObiD = array();
                $iObiD['nopb'] = $noPB;
                $iObiD['plu'] = $row->PLU;
                $iObiD['unit'] = $row->unit;
                $iObiD['frac'] = $row->frac;
                $iObiD['qty'] = $row->qty;
                $iObiD['harga'] = $row->hargatot;
                $iObiD['create_dt'] = $tglNow;

                if (in_array($iObiD, $InputToD)){
                    continue;
                }
                array_push($InputToD, $iObiD);
            }

            if (!empty($promosi)) {
                foreach ($promosi as $row) {
                    $iObiP = array();
                    $iObiP['nopb'] = $noPB;
                    $iObiP['tipe'] = $row->TIPE_PROMOSI;
                    $iObiP['jenis'] = $row->JENIS_PROMOSI;
                    $iObiP['kode'] = $row->KD_PROMOSI;
                    $iObiP['nama'] = $row->NM_PROMOSI;
                    $iObiP['prdcd'] = $row->KD_PLU;
                    $iObiP['qty'] = $row->QTY;
                    $iObiP['kelipatan'] = $row->KELIPATAN;
                    $iObiP['rupiah'] = $row->RUPIAH;
                    $iObiP['keterangan'] = $row->KET_HADIAH;
                    $iObiP['kiosk'] = $row->FLAG_KIOSK;
                    $iObiP['hadiah'] = $row->JENIS_HADIAH;
                    $iObiP['create_dt'] = $tglNow;

                    if (in_array($iObiP, $InputToP)){
                        continue;
                    }
                    array_push($InputToP, $iObiP);
                }
            } 
            /**    END   **/

            $iObiS = array();
            $iObiS['kdcabang'] = $kdCabang;
            $iObiS['nopb'] = $noPB;
            $iObiS['status'] = 'READY';
            $iObiS['create_dt'] = $tglNow;
            array_push($InputToS, $iObiS);

            $iObiH = array();
            $iObiH['kdcabang'] = $kdCabang;
            $iObiH['kdmember'] = $member;
            $iObiH['nopb'] = $noPB;
            $iObiH['nopo'] = $noPO;
            $iObiH['alamat'] = $alamat;
            $iObiH['freekirim'] = $freeKirim;
            $iObiH['nohp'] = $noHP;
            $iObiH['email'] = $email;
            $iObiH['namapenerima'] = $namaPenerima;
            $iObiH['namawp'] = $namaWP;
            $iObiH['nowp'] = $noWP;
            $iObiH['alamatwp'] = $alamatWP;
            $iObiH['jarak'] = $jarak;
            $iObiH['adminfee'] = $adminFee;
            $iObiH['ongkir'] = $ongkir;
            $iObiH['potongkir'] = $potOngkir;
            $iObiH['iddevice'] = $idDevice;
            $iObiH['create_dt'] = $tglNow;
            array_push($InputToH, $iObiH);


			//HAPUS DL BIAR GA DOUBLE
            DB::connection($con)->table(config('global_var.tmi_detail'))->where('nopb', $noPB)->delete();
            DB::connection($con)->table(config('global_var.tmi_header'))->where('nopb', $noPB)->delete();
            DB::connection($con)->table(config('global_var.tmi_status'))->where('nopb', $noPB)->delete();
            DB::connection($con)->table(config('global_var.tmi_promo'))->where('nopb', $noPB)->delete();


            DB::connection($con)->table(config('global_var.tmi_detail'))->insert($InputToD);
            DB::connection($con)->table(config('global_var.tmi_header'))->insert($InputToH);
            DB::connection($con)->table(config('global_var.tmi_status'))->insert($InputToS);
            DB::connection($con)->table(config('global_var.tmi_promo'))->insert($InputToP);

            $response['status'] = 1;
            $response['pesan'] = "SUKSES!";

            DB::commit();

            $jamTerimaPB = Carbon::now();
			
            $this->insertLogs($request, 'uploadPB_TMI', "SUKSES!", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);

            return response()->json($response);
        }
        catch (\Exception $e){
            DB::rollback();
            $response['status'] = 0;
            $response['pesan'] = "GAGAL INSERT";
            $response['error'] = $e;

            DB::beginTransaction();
            $this->insertLogs($request, 'uploadPB_TMI', "GAGAL INSERT", $kdCabang, $noPB, $jamSendPB, $jamTerimaPB);
            DB::commit();

            return response()->json($response);
        }
    }

    public function getConnection($igr_code){
        $con = config('ora_connection.'.$igr_code);
        return $con;
    }
	
	public function getPGConnection($igr_code){
        $con = config('pg_connection.'.$igr_code);
        return $con;
    }

    public function getSimConnection($igr_code){
        $con = config('sim_connection.'.$igr_code);
        return $con;
    }

    public function getAlamat(Request $request){
        $con = 'klikigr';
        $response = array();

        try {
            $kdCabang = $request->kd_cabang;
            $noPB = $request->no_order;

            $kdCabang = preg_replace('/\s/', '', $kdCabang);
            $noPB = preg_replace('/\s/', '', $noPB);

            $noPB = strtoupper($noPB);
            $noPB = str_replace('TRX', '', $noPB);			

            //GET DATA
            $data = DB::connection($con)->table('transaction_headers as h')
                    ->join('members as m', function ($join) {
                        $join->on('m.id', '=', 'h.userid');
                      })
                    ->select('h.kode_cabang as kodecabang', 
                             'h.kode_transaksi as nomororder', 
                             'm.nama as nama', 
                             DB::raw('concat(h.shipping_address, \', \',
                                     h.shipping_subdistrict, \', \',
                                     h.shipping_district, \', \',
                                     h.shipping_city, \', \',
                                     h.shipping_province
                              ) as address'),
                             'h.shipping_postal as postalcode', 
                             'h.phone as phonenumber',
							 'h.lat as latitude',
							 'h.lng as longitude',
                             'h.status_id as status'
                            )
                    ->where('h.kode_cabang', '=' , $kdCabang)
                    ->whereraw("CONCAT('0' , UPPER(COALESCE(h.no_pb,h.kode_transaksi))) LIKE UPPER('%" . $noPB . "%') ")
                    ->first();

            if(!empty($data)) {
                $response['ResponseCode'] = '1';
                $response['ResponseMessage'] = 'Berhasil';
                $response['CustomerName'] = $data->nama;
                $response['CustomerAddress'] = $data->address;
                $response['CustomerPostalCode'] = $data->postalcode;
                $response['CustomerPhoneNumber'] = $data->phonenumber;
                $response['CustomerLatitude'] = $data->latitude;
                $response['CustomerLongitude'] = $data->longitude;

            } else {
                $response['ResponseCode'] = '0';
                $response['ResponseMessage'] = 'Pesanan Tidak Ditemukan';
                $response['CustomerName'] = '';
                $response['CustomerAddress'] = '';
                $response['CustomerPostalCode'] = '';
                $response['CustomerPhoneNumber'] = '';
                $response['CustomerLatitude'] = '';
                $response['CustomerLongitude'] = '';
            }
            
        }
        catch (\Exception $e){
            $response['ResponseCode'] = '0';
            $response['ResponseMessage'] = $e->getMessage();
            $response['CustomerName'] = '';
            $response['CustomerAddress'] = '';
            $response['CustomerPostalCode'] = '';
            $response['CustomerPhoneNumber'] = '';
            $response['CustomerLatitude'] = '';
            $response['CustomerLongitude'] = '';
        }

        return response()->json($response);        
    }
	
	public function getAlamatSPI(Request $request){
        $con = 'spi';
        $response = array();

        try {
            $kdCabang = $request->kd_cabang;
            $noPB = $request->no_order;

            $kdCabang = preg_replace('/\s/', '', $kdCabang);
            $noPB = preg_replace('/\s/', '', $noPB);

            $noPB = strtoupper($noPB);
            $noPB = str_replace('TRX', '', $noPB);

            //GET DATA
            $data = DB::connection($con)->table('transaction_headers as h')
                    ->join('members as m', function ($join) {
                        $join->on('m.id', '=', 'h.userid');
                      })
                    ->select('h.kode_cabang as kodecabang', 
                             'h.kode_transaksi as nomororder', 
                             'm.nama as nama', 
                             DB::raw('concat(h.shipping_address, \', \',
                                     h.shipping_subdistrict, \', \',
                                     h.shipping_district, \', \',
                                     h.shipping_city, \', \',
                                     h.shipping_province
                              ) as address'),
                             'h.shipping_postal as postalcode', 
                             'h.phone as phonenumber',
							 'h.lat as latitude',
							 'h.lng as longitude',
                             'h.status_id as status'
                            )
                    ->where('h.kode_cabang', '=' , $kdCabang)
                    ->whereraw("CONCAT('0' , UPPER(COALESCE(h.no_pb,h.kode_transaksi))) LIKE UPPER('%" . $noPB . "%') ")
                    ->first();
 
            if(!empty($data)) {
                $response['ResponseCode'] = '1';
                $response['ResponseMessage'] = 'Berhasil';
                $response['CustomerName'] = $data->nama;
                $response['CustomerAddress'] = $data->address;
                $response['CustomerPostalCode'] = $data->postalcode;
                $response['CustomerPhoneNumber'] = $data->phonenumber;
                $response['CustomerLatitude'] = $data->latitude;
                $response['CustomerLongitude'] = $data->longitude;

            } else {
                $response['ResponseCode'] = '0';
                $response['ResponseMessage'] = 'Pesanan Tidak Ditemukan';
                $response['CustomerName'] = '';
                $response['CustomerAddress'] = '';
                $response['CustomerPostalCode'] = '';
                $response['CustomerPhoneNumber'] = '';
                $response['CustomerLatitude'] = '';
                $response['CustomerLongitude'] = '';
            }
            
        }
        catch (\Exception $e){
            $response['ResponseCode'] = '0';
            $response['ResponseMessage'] = $e->getMessage();
            $response['CustomerName'] = '';
            $response['CustomerAddress'] = '';
            $response['CustomerPostalCode'] = '';
            $response['CustomerPhoneNumber'] = '';
            $response['CustomerLatitude'] = '';
            $response['CustomerLongitude'] = '';
        }

        return response()->json($response);        
    }
	
	public function updateTerimaPesanan_NEW(Request $request){
		if (in_array($request->kd_cabang, config('global_var.db_postgre'))) {
			$response = $this->updateTerimaPesanan_Postgre($request);
		} else {
			$response = $this->updateTerimaPesanan($request);
		}
		return $response;
	}

    public function updateTerimaPesanan(Request $request){
        $klikCon = 'klikigr';
        $response = array();

        try {
            $igr_code = $request->kd_cabang;
            $noPB = $request->no_pb;
            $tmp = explode('/', $noPB);
            $idTrans = (int)$tmp[0];
            $user = $request->userid;

            $noPB = strtoupper($noPB);
            $noPB = str_replace('/WEB', '', $noPB);
            $noPB = str_replace('/APP', '', $noPB);

            $con = $this->getConnection($igr_code);

            if ($con != '0') {
                try {
                    $oraPB = DB::connection($con)->table('tbtr_obi_h')
                        ->leftJoin('tbtr_jualheader', function ($join) {
                                    $join->on('obi_nostruk', '=', 'jh_transactionno');
                                    $join->on('TRUNC(obi_tglstruk)', '=', 'TRUNC(jh_transactiondate)');
                                    $join->on('obi_kdmember', '=', 'jh_cus_kodemember');
                                    $join->on('obi_kdstation', '=', 'jh_cashierstation');
                                    $join->on('obi_tipe', '=', 'jh_transactiontype');
                                })
                        ->whereraw("UPPER(obi_nopb) LIKE UPPER('%" . $noPB . "%') ")
                        ->first();
                }
                catch (\Exception $e){
                    $response['ResponseCode'] = '0';
                    $response['ResponseMessage'] = $e->getMessage();
                    return response()->json($response);
                }

                if (!empty($oraPB)) {
                    $newStatus = '8';
                    $keterangan = 'Pesanan Diterima Customer';
					
					//** FLAG SPI
					$flagSPI = DB::connection($con)->table('tbmaster_perusahaan')
						->whereRaw('UPPER(prs_singkatancabang) LIKE \'SPI%\'')
						->count();
						
					if ($flagSPI > 0) {
						$klikCon = 'spi';
					}

                    try{
                        $sukses = DB::connection($klikCon)->table('transaction_headers')
										->where('kode_transaksi', '=', $idTrans)
										->update(['status_id' => $newStatus,
											      'updated_at' => Carbon::now()]);
											
						if ($sukses == false) {
							$response['ResponseCode'] = '0';
							$response['ResponseMessage'] = 'Gagal Update Database Online';
							return response()->json($response);
						} 

                        DB::connection($klikCon)->table('log_status_order')
                            ->insert(['kode_cabang' => $igr_code,
                                'kode_trans' => $idTrans,
                                'status' => $newStatus,
                                'keterangan' => $keterangan,
                                'created_at' => Carbon::now()]);

                        DB::connection($con)->table('tbtr_obi_h')
                            ->whereraw("UPPER(obi_nopb) LIKE UPPER('%" . $noPB . "%') ")
                            ->update(['obi_userambil' => $user,
                                'obi_tglambil' => Carbon::now()]); 
								
						// UPDATE STATUS GURIH - 7
						if (str_contains(strtoupper($noPB),"/500/")) {
							$url = config('global_var.url_gurih');
							$postData["trxid"] = $idTrans;
							$postData["status_id"] = "7";
							
							$ch = curl_init($url);
							curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
							curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
							curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
							curl_setopt($ch, CURLOPT_HTTPHEADER, array(
								'X-api-key: ' . config('global_var.key_gurih'),
								'Content-Type: application/json'
							));
							curl_setopt($ch, CURLOPT_TIMEOUT, 10);
							curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
							curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
							curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
						
							//execute post
							$result = curl_exec($ch);
							
							//close connection
							curl_close($ch);
							
							DB::connection($con)->table('log_status_gurih')
                            ->insert([
								'nopb' => $noPB,
                                'notrans' => $idTrans,
                                'status_id' => '7',
                                'url' => $url,
								'post_data' => json_encode($postData),
								'response' => $result,
                                'create_dt' => Carbon::now()
							]);
						}
                    }
                    catch (\Exception $e){
                        $response['ResponseCode'] = '0';
                        $response['ResponseMessage'] = $e->getMessage();
                        return response()->json($response);
                    }
                }
                else {
                    $response['ResponseCode'] = '0';
                    $response['ResponseMessage'] = 'Pesanan Tidak Ditemukan';
                    return response()->json($response);
                }
            }
            $response['ResponseCode'] = '1';
            $response['ResponseMessage'] = 'Berhasil Update Pesanan';
            return response()->json($response);            
        }
        catch (\Exception $e){
            $response['ResponseCode'] = '0';
            $response['ResponseMessage'] = $e->getMessage();
            return response()->json($response);            
        }
    }

    public function updateTerimaPesanan_Postgre(Request $request){
        $klikCon = 'klikigr';
        $response = array();

        try {
            $igr_code = $request->kd_cabang;
            $noPB = $request->no_pb;
            $tmp = explode('/', $noPB);
            $idTrans = (int)$tmp[0];
            $user = $request->userid;

            $noPB = strtoupper($noPB);
            $noPB = str_replace('/WEB', '', $noPB);
            $noPB = str_replace('/APP', '', $noPB);

            $con = $this->getConnection($igr_code);

            if ($con != '0') {
                try {
                    $oraPB = DB::connection($con)->table('tbtr_obi_h')
                        ->leftJoin('tbtr_jualheader', function ($join) {
                                    $join->on('obi_nostruk', '=', 'jh_transactionno');
                                    $join->on(DB::raw('DATE(obi_tglstruk)'), '=',  DB::RAW('DATE(jh_transactiondate)'));
                                    $join->on('obi_kdmember', '=', 'jh_cus_kodemember');
                                    $join->on('obi_kdstation', '=', 'jh_cashierstation');
                                    $join->on('obi_tipe', '=', 'jh_transactiontype');
                                })
                        ->whereraw("UPPER(obi_nopb) LIKE UPPER('%" . $noPB . "%') ")
                        ->first();
                }
                catch (\Exception $e){
                    $response['ResponseCode'] = '0';
                    $response['ResponseMessage'] = $e->getMessage();
                    return response()->json($response);
                }

                if (!empty($oraPB)) {
                    $newStatus = '8';
                    $keterangan = 'Pesanan Diterima Customer';
					
					//** FLAG SPI
					$flagSPI = DB::connection($con)->table('tbmaster_perusahaan')
						->whereRaw('UPPER(prs_singkatancabang) LIKE \'SPI%\'')
						->count();
						
					if ($flagSPI > 0) {
						$klikCon = 'spi';
					}

                    try{
                        $sukses = DB::connection($klikCon)->table('transaction_headers')
										->where('kode_transaksi', '=', $idTrans)
										->update(['status_id' => $newStatus,
											      'updated_at' => Carbon::now()]);
											
						if ($sukses == false) {
							$response['ResponseCode'] = '0';
							$response['ResponseMessage'] = 'Gagal Update Database Online';
							return response()->json($response);
						} 
						
						DB::connection($con)->table('tbtr_obi_h')
                            ->whereraw("UPPER(obi_nopb) LIKE UPPER('%" . $noPB . "%') ")
                            ->update(['obi_userambil' => $user,
                                'obi_tglambil' => Carbon::now()]); 

                        DB::connection($klikCon)->table('log_status_order')
                            ->insert(['kode_cabang' => $igr_code,
                                'kode_trans' => $idTrans,
                                'status' => $newStatus,
                                'keterangan' => $keterangan,
                                'created_at' => Carbon::now()]);
								
						// UPDATE STATUS GURIH - 7
						if (str_contains(strtoupper($noPB),"/500/")) {
							$url = config('global_var.url_gurih');
							$postData["trxid"] = $idTrans;
							$postData["status_id"] = "7";
							
							$ch = curl_init($url);
							curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
							curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
							curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
							curl_setopt($ch, CURLOPT_HTTPHEADER, array(
								'X-api-key: ' . config('global_var.key_gurih'),
								'Content-Type: application/json'
							));
							curl_setopt($ch, CURLOPT_TIMEOUT, 10);
							curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
							curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
							curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
						
							//execute post
							$result = curl_exec($ch);
							
							//close connection
							curl_close($ch);
							
							DB::connection($con)->table('log_status_gurih')
                            ->insert([
								'nopb' => $noPB,
                                'notrans' => $idTrans,
                                'status_id' => '7',
                                'url' => $url,
								'post_data' => json_encode($postData),
								'response' => $result,
                                'create_dt' => Carbon::now()
							]);
						}
                    }
                    catch (\Exception $e){
                        $response['ResponseCode'] = '0';
                        $response['ResponseMessage'] = $e->getMessage();
                        return response()->json($response);
                    }
                }
                else {
                    $response['ResponseCode'] = '0';
                    $response['ResponseMessage'] = 'Pesanan Tidak Ditemukan';
                    return response()->json($response);
                }
            }
            $response['ResponseCode'] = '1';
            $response['ResponseMessage'] = 'Berhasil Update Pesanan';
            return response()->json($response);            
        }
        catch (\Exception $e){
            $response['ResponseCode'] = '0';
            $response['ResponseMessage'] = $e->getMessage();
            return response()->json($response);            
        }
    }
	
	public function getPOStatus(Request $request){
        $po_no = $request->po_no;
        $igr_code = $request->igr_code;
        $con = $this->getConnection($igr_code);

        if($con == '0'){
            return response()->json(array('error' => 'igr_code_invalid'), 400);
        }

        try{
			if (in_array($igr_code, config('global_var.db_postgre'))) {
			}
			else {	
			}
			/*
			$POStat = DB::connection($con)->table('tbtr_obi_h')
					->join('tbtr_obi_d', function($join)
                    {
                        $join->on('tbtr_obi_h.obi_notrans', '=', 'tbtr_obi_d.obi_notrans');
                        $join->on('tbtr_obi_h.obi_tgltrans', '=', 'tbtr_obi_d.obi_tgltrans');
                    })
                    ->join('tbhistory_obi_d', function($join)
                    {
                        $join->on('tbtr_obi_h.obi_notrans', '=', 'tbhistory_obi_d.obi_notrans');
                        $join->on('tbtr_obi_h.obi_tgltrans', '=', 'tbhistory_obi_d.obi_tgltrans');
                        $join->on('SUBSTR(tbtr_obi_d.obi_prdcd,1,6)', '=', 'SUBSTR(tbhistory_obi_d.obi_prdcd,1,6)');
                    })
                    ->select('tbhistory_obi_d.obi_prdcd plu','tbtr_obi_d.obi_qtyrealisasi qty','tbtr_obi_d.obi_hargasatuan as harga', 'tbtr_obi_d.obi_ppn as ppn', 'tbtr_obi_d.obi_diskon as diskon', 'tbtr_obi_d.obi_cashback as cashback',
                        DB::Raw('ROUND((tbtr_obi_d.obi_qtyrealisasi * (tbtr_obi_d.obi_hargasatuan+tbtr_obi_d.obi_ppn))-(tbtr_obi_d.obi_diskon*tbtr_obi_d.obi_qtyrealisasi)-(tbtr_obi_d.obi_qtyrealisasi*tbtr_obi_d.obi_cashback), 2) AS subtotal'))
                    ->whereRaw("obi_nopo = '" . $po_no . "'")
					->whereRaw("tbtr_obi_h.obi_recid = '6'")
                    ->orderby('tbhistory_obi_d.obi_prdcd')
                    ->get();	
			*/
			$POStat = DB::connection($con)
				->select(DB::raw("
					select 
					  tbhistory_obi_d.obi_prdcd plu, 
					  tbtr_obi_d.obi_qtyrealisasi qty, 
					  tbtr_obi_d.obi_hargasatuan as harga, 
					  tbtr_obi_d.obi_ppn as ppn, 
					  tbtr_obi_d.obi_diskon as diskon, 
					  tbtr_obi_d.obi_cashback as cashback, 
					  ROUND((tbtr_obi_d.obi_qtyrealisasi * (tbtr_obi_d.obi_hargasatuan+tbtr_obi_d.obi_ppn))-(tbtr_obi_d.obi_diskon*tbtr_obi_d.obi_qtyrealisasi)-(tbtr_obi_d.obi_qtyrealisasi*tbtr_obi_d.obi_cashback), 2) AS subtotal 
					from tbtr_obi_h 
					join tbtr_obi_d 
					  on tbtr_obi_h.obi_notrans = tbtr_obi_d.obi_notrans 
					 and tbtr_obi_h.obi_tgltrans = tbtr_obi_d.obi_tgltrans 
					join tbhistory_obi_d 
					  on tbtr_obi_h.obi_notrans = tbhistory_obi_d.obi_notrans 
					 and tbtr_obi_h.obi_tgltrans = tbhistory_obi_d.obi_tgltrans 
					 and SUBSTR(tbtr_obi_d.obi_prdcd,1,6) = SUBSTR(tbhistory_obi_d.obi_prdcd,1,6) 
					where obi_nopo = '" . $po_no . "' 
					  and tbtr_obi_h.obi_recid = '6' 
					order by tbhistory_obi_d.obi_prdcd asc"
				));
			
        }catch(\Exception $e){
			// return $e->getMessage();
            return response()->json(array('error' => 'db_connection_timed_out', 'connection'=>$con), 503);
        }

        if(count($POStat) == 0){
            return response()->json(array('error' => 'order_not_found'), 400);
        }

        return response()->json(array('po_items' => $POStat), 200);
    }
	
	public function pushRefund(Request $request) {
		$response = array();
		$jenisTrans = $request->jenisTrans;
		$kodeigr = $request->kdigr;
		$kodeTrans = $request->kodeTrans;
		$nominalRefund = $request->nominalRefund;
		$nominalStruk = $request->nominalStruk;
		$keterangan = "";
		
		if ($jenisTrans == 'spi') {
			$urlRefund = config('global_var.url_refund_spi');
			$keterangan = config('global_var.ket_spi');
   
			// $url = $urlRefund . 'jobgetrefund';
			// $param = '?kode=' . $kodeTrans . '&nominal_refund=' . $nominalRefund . '&nominal_struk=' . $nominalStruk;
			
			// $url = $url . $param;                                                
			// $ch = curl_init($url);
			// curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
			// curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			// curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			// curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
			// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			// curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
   
		} else {
			$urlRefund = config('global_var.url_refund_klik');
			$keterangan = config('global_var.ket_klik');
   
			$url = $urlRefund . 'jobgetrefund';
			$param = array();
			$param['kode'] = $kodeTrans;
			$param['nominal_refund'] = $nominalRefund;
			$param['nominal_struk'] = $nominalStruk;
			
			// $url = $url;
			// $ch = curl_init($url);
			// curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
			// curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($param));
			// curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			// curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			// curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
			// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			// curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
			// curl_setopt($ch, CURLOPT_HTTPHEADER, [
			// 	'Content-Type: application/json',
			// 	'x-api-key: ' . config('global_var.key_refund')
			// ]);
		}
		
		$url = $urlRefund . 'jobgetrefund';
		$param = '?kode=' . $kodeTrans . '&nominal_refund=' . $nominalRefund . '&nominal_struk=' . $nominalStruk;
		
		$url = $url . $param;
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		
		//execute post
		$code = '200';
		try {
			$result = curl_exec($ch);
					   
			$code = '200';
			$message = $result;
		}
		catch (\Exception $e){
			$result = $e->getMessages();
			$code = '500';
			$message = $result;
		}

		//close connection
		curl_close($ch);
		
		//Insert log_jobgetrefund
		DB::connection('api_igr')->table(config('global_var.log_refund'))
			->insert([
				'kodeigr' => $kodeigr,
				'notrans' => $kodeTrans,
				'url' => $keterangan . ' - ' . $url,
				'param' => $param,
				'response' => $result,
				'created_at' => Carbon::now()]);
		
		$response['code'] = $code;
        $response['message'] = $message;
		return response()->json($response);
	}
	
	public function getPBKlikSPI(Request $request) {
		$response = array();
		$jenisTrans = $request->jenisTrans;
		$kodeigr = $request->kdigr;
		$kodeTrans = $request->kodeTrans;
		$code = '200';
		
		$response['code'] = $code;
        $response['message'] = "SEDANG DALAM PENGEMBANGAN";
		return response()->json($response);
		
		//CREATE PARAMETER
		if ($jenisTrans == 'spi') {
			$klikCon = 'spi';
			$urlPB = config('global_var.url_push_spi');
		} else {
			$klikCon = 'klikigr';
			$urlPB = config('global_var.url_push_klik');
		}
		$param = array();
		$param['trxid'] = $kodeTrans;
		
		//CHECK PB SESUAI CABANGNYA ATAU TIDAK
		$cekPB = DB::connection($klikCon)->table('transaction_headers')
					->where('kode_cabang', '=', $kodeigr)
					->where('kode_transaksi', '=', $kodeTrans)
					->count();
		
		if ($cekPB == 0) {
			$response['code'] = $code;
			$response['message'] = 'PB BUKAN CABANG ' . $kodeigr;
			return response()->json($response);
		}
		
		//PUSH PB MANUAL
		$ch = curl_init($urlPB);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 100);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 100);
		curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $param);
	
		//execute post
		try {
			$result = curl_exec($ch);
			$code = '200';
			$message = $result;
		}
		catch (\Exception $e){
			$result = $e->getMessages();
			$code = '500';
			$message = $result;
		}

		//close connection
		curl_close($ch);
		$response['code'] = $code;
        $response['message'] = $message;
		return response()->json($response);
	}
	
	public function InquiryMemberOnline(Request $request) {
		$urlMemberOL = 'https://member-online-igr.mitraindogrosir.co.id/prod';
		$api_key = 'jCDZJqLaHV9cULviK0RFWaKGMGhOK4cT4SxEMLuN';
		$client_key = '4n0su9jij936e4emfq8395slqt';
		$clientKeyToken = '4n0su9jij936e4emfq8395slqt';
		$clientSecretToken = 'i0bf03fgg9m5tb66lb86dtj2ulu2foavsopv9mbno2ofpovcbbm';
		$timestamp = Carbon::now()->format('Y-m-d') . 'T' . Carbon::now()->format('H:i:s') . '+07:00';
		$param = array();
		$param['phone_number'] = $request->nohp;
		
		$response = array();
		$response['code'] = '200';
		$response['message'] = '';
		$response['data'] = '';
		
		// GET SIGNATURE
		$signature = $this->generateSignature(
			$client_key,
			$timestamp,
			$param
		);
		
		// GET TOKEN
		$url = $urlMemberOL . '/oauth2/token';
		$ch = curl_init($url);
		
		$paramToken = array();
		$paramToken['x-client-key'] = $clientKeyToken;
		$paramToken['x-client-secret'] = $clientSecretToken;
		
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paramToken));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'x-api-key: ' . $api_key,
		]);
		
		try {
			$result = curl_exec($ch);
			$json_res = json_encode($result);
			$obj_res = json_decode($result);
		}
		catch (\Exception $e){
			$response['code'] = '500';
			$response['message'] = 'Error Get Token';
			return json_encode($response);
			
		}
		curl_close($ch);
		
		if ($obj_res->response_status == 'OK') {
			$token = $obj_res->access_data->access_token;
		} else {
			$response['code'] = '500';
			$response['message'] = 'Error Get Token';
			return json_encode($response);
		}
		
		// INQUIRY MEMBER
		$url = $urlMemberOL . '/inquiry/by-phone';
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($param));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'x-api-key: ' . $api_key,
			'x-client-key: ' . $client_key,
			'x-timestamp: ' . $timestamp,
			'x-signature: ' . $signature,
			'Authorization: ' . $token,
		]);
		
		try {
			$result = curl_exec($ch);
			$json_res = json_encode($result);
			$obj_res = json_decode($result);
		}
		catch (\Exception $e){
			$response['code'] = '500';
			$response['message'] = 'Error Inquiry Member';
			return json_encode($response);
			
		}
		curl_close($ch);
		
		if ($obj_res->is_found) {
			$dataMember = array();
			$dataMember['member_branch'] = $obj_res->user_data->member_data[0]->branch_code;
			$dataMember['member_code'] = $obj_res->user_data->member_data[0]->member_code;
			$dataMember['member_name'] = $obj_res->user_data->member_data[0]->member_name;
			$dataMember['member_type'] = $obj_res->user_data->member_data[0]->member_type;
			$dataMember['member_hp'] = $request->nohp;
			$dataMember['member_email'] = $obj_res->user_data->member_data[0]->email;
			$dataMember['member_ktp'] = $obj_res->user_data->ktp_number;
			$dataMember['member_registered'] = $obj_res->user_data->member_data[0]->registered_at;
			$dataMember['member_registered'] = str_replace('T',' ',$dataMember['member_registered']);
			$dataMember['member_otp_verified'] = $obj_res->user_data->member_data[0]->is_otp_verified;
			$splitTime = explode(".",$dataMember['member_registered']);
			$dataMember['member_registered'] = $splitTime[0];
			
			$response['code'] = '200';
			$response['message'] = 'OK';
			$response['data'] = $dataMember;
			return json_encode($response);
		}
		else {
			$response['code'] = '500';
			$response['message'] = 'Member Not Found';
			return json_encode($response);
		}
	}
	
	public function InquiryMemberOnlineByMember(Request $request) {
		$urlMemberOL = 'https://member-online-igr.mitraindogrosir.co.id/prod';
		$api_key = 'jCDZJqLaHV9cULviK0RFWaKGMGhOK4cT4SxEMLuN';
		$client_key = '4n0su9jij936e4emfq8395slqt';
		$clientKeyToken = '4n0su9jij936e4emfq8395slqt';
		$clientSecretToken = 'i0bf03fgg9m5tb66lb86dtj2ulu2foavsopv9mbno2ofpovcbbm';
		$timestamp = Carbon::now()->format('Y-m-d') . 'T' . Carbon::now()->format('H:i:s') . '+07:00';
		$param = array();
		$param['member_code'] = $request->kdmember;
		
		$response = array();
		$response['code'] = '200';
		$response['message'] = '';
		$response['data'] = '';
		
		// GET SIGNATURE
		$signature = $this->generateSignature(
			$client_key,
			$timestamp,
			$param
		);
		
		// GET TOKEN
		$url = $urlMemberOL . '/oauth2/token';
		$ch = curl_init($url);
		
		$paramToken = array();
		$paramToken['x-client-key'] = $clientKeyToken;
		$paramToken['x-client-secret'] = $clientSecretToken;
		
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paramToken));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'x-api-key: ' . $api_key,
		]);
		
		try {
			$result = curl_exec($ch);
			$json_res = json_encode($result);
			$obj_res = json_decode($result);
		}
		catch (\Exception $e){
			$response['code'] = '500';
			$response['message'] = 'Error Get Token';
			return json_encode($response);
		}
		curl_close($ch);
		
		if ($obj_res->response_status == 'OK') {
			$token = $obj_res->access_data->access_token;
		} else {
			$response['code'] = '500';
			$response['message'] = 'Error Get Token';
			return json_encode($response);
		}
		// INQUIRY MEMBER
		$url = $urlMemberOL . '/inquiry/by-member-code';
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($param));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'x-api-key: ' . $api_key,
			'x-client-key: ' . $client_key,
			'x-timestamp: ' . $timestamp,
			'x-signature: ' . $signature,
			'Authorization: ' . $token,
		]);
		
		try {
			$result = curl_exec($ch);
			$json_res = json_encode($result);
			$obj_res = json_decode($result);
		}
		catch (\Exception $e){
			$response['code'] = '500';
			$response['message'] = 'Error Inquiry Member';
			return json_encode($response);
			
		}
		curl_close($ch);
		
		if ($obj_res->is_found) {
			$dataMember = array();
			$dataMember['member_branch'] = $obj_res->user_data->member_data[0]->branch_code;
			$dataMember['member_code'] = $obj_res->user_data->member_data[0]->member_code;
			$dataMember['member_name'] = $obj_res->user_data->member_data[0]->member_name;
			$dataMember['member_type'] = $obj_res->user_data->member_data[0]->member_type;
			$dataMember['member_hp'] = $obj_res->user_data->phone_number;
			$dataMember['member_email'] = $obj_res->user_data->member_data[0]->email;
			$dataMember['member_ktp'] = $obj_res->user_data->ktp_number;
			$dataMember['member_registered'] = $obj_res->user_data->member_data[0]->registered_at;
			$dataMember['member_registered'] = str_replace('T',' ',$dataMember['member_registered']);
			$dataMember['member_otp_verified'] = $obj_res->user_data->member_data[0]->is_otp_verified;
			$splitTime = explode(".",$dataMember['member_registered']);
			$dataMember['member_registered'] = $splitTime[0];
			
			$response['code'] = '200';
			$response['message'] = 'OK';
			$response['data'] = $dataMember;
			return json_encode($response);
		}
		else {
			$response['code'] = '500';
			$response['message'] = 'Member Not Found';
			return json_encode($response);
		}
	}
	
	
	public function generateSignature($clientKey, $timestamp, $payload) {
		// Create the string to sign
		$stringToSign = $clientKey . '|' . $timestamp . '|' . json_encode($payload);
		
		// Load the private key
		$pathPrivateKey = storage_path('app/keys/memberOnline/privateKey.pem');
		$privateKey = file_get_contents($pathPrivateKey,true);
		
		// Create the signature
		$signature = '';
		openssl_sign($stringToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256);

		// Encode signature in base64
		$base64Signature = base64_encode($signature);

		return $base64Signature;
	}
}