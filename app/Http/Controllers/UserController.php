<?php

namespace App\Http\Controllers;

use DB;
use Hash;
use Carbon\Carbon;
use App\Model\User;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

class UserController extends Controller
{
    public function login(Request $request){
        if (isset($request->userid) && isset($request->userpwd)){
            $user = $request->userid;
            $pwd = $request->userpwd;
            $count = User::where('userid', '=', $user)
                ->where('userpassword', '=', $pwd)
                ->count();
            return "$count";
        }
        else {
            return "User ID dan Password tidak boleh kosong";
        }
    }

    public function insert(){
        $user = new User;
        $user->name = 'IPP';
        $user->email  =   'IPP';
        $user->password = Hash::make('IPP');
        $user->save();
    }

    public function getUser(){
        $response = array();
        $user = User::all();
        foreach($user as $row){
            $users = array();
            $users['email'] = $row->email;
            $users['name'] = $row->name;
            $users['password'] = $row->password;
            array_push($response, $users);
        }
        return response()->json($response);
    }
    
    public function sendToRey(){
        $data = array();

        $con = '';

        $arrIGR = array(
        //        "01",
        //        "03",
        //        "04",
        //        "05",
        //        "06",
        //        "15",
        //        "16",
        //        "17",
            "18",
        //        "20",
        //        "21",
        //        "22",
        //        "25",
        //        "26",
        //        "27",
        //        "28",
        //        "31",
        //        "32",
        //        "33",
        //        "35",
        //    "36",
        //    "37"
        );

        foreach ($arrIGR as $igr_code) {
            try {
                $con = config('ora_connection.'.$igr_code);

                $listPB = DB::connection($con)->table('tbtr_obi_h')
                    ->select(
                        'obi_kodeigr kdCabang',
                        '\'SJ\' || to_char(obi_tgltrans, \'RRRRMMDD\') || NVL(obi_notrans,\'00000\') noAWB',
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
                    ->where('TO_CHAR(obi_tgltrans, \'RRRRMMDD\')', '>=', '20190104')
                    ->where('obi_freeongkir', '<>', 'T')
                    ->get();

                if (count($listPB) > 0) {
                    $counter = 0;
                    foreach ($listPB as $pb) {
                        $counter += 1;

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

                        if ($counter == 6) {
                            $arrHeaders['alamat'] = 'SUNTER MALL';
                            $arrHeaders['lat_alamat'] = -6.138205;
                            $arrHeaders['lng_alamat'] = 106.8687602;
                            array_push($data, $arrHeaders);
                        }

                        /*if ($counter == 7) {
                            break;
                        }*/

                        array_push($data, $arrHeaders);
                       // break;
                    }
                }
            } catch (\Exception $e) {
                echo $igr_code . '-' . $con . ' : ERROR ' . ', ' . $e->getMessage() . '<br>';
                continue;
            }
        }

        $url = 'http://172.31.3.226:81/api/insertDUTU';
        //$url = 'http://172.31.2.118/aldoapi_sim/public/insertDUTU';


        $dataJSON = response()->json(['dutu'=>$data]);

        $dataJSON = array();
        $dataJSON['dutu'] = $data;

        //$dataJSON['lala'] = "Rey";
        //$dataJSON['lulu'] = 100;

        //return json_encode($data);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dataJSON));
        //curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        //curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: Authorization/json']);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6IjcxNGNkYjY2NjU2NDk3NWIxNTZhMGVlOWZjMjNkMWExYWU5MjRlYTllZDM3MDdhNjBiNzliNDg1MDgzYjQ2ZmRiMGNkNzBjMWNkMjdiMjc0In0.eyJhdWQiOiIxIiwianRpIjoiNzE0Y2RiNjY2NTY0OTc1YjE1NmEwZWU5ZmMyM2QxYTFhZTkyNGVhOWVkMzcwN2E2MGI3OWI0ODUwODNiNDZmZGIwY2Q3MGMxY2QyN2IyNzQiLCJpYXQiOjE1NDc1MzQ0NzAsIm5iZiI6MTU0NzUzNDQ3MCwiZXhwIjoxNTc5MDcwNDcwLCJzdWIiOiIyIiwic2NvcGVzIjpbXX0.FzE7AT9l8Jx6k8HJOatKGG6AdS-7VAocMJeT4Fq_sF2dHLyx2KvXVgLp79inCMlq-GKv45JwJ-4iPRQW2el1BKzRM9btc786xBc9knhXrw45UN7q-kSHUFNEuqj9U5-1wCAM0UFlkSvduKvcSr7XJddn9LBFXqKSZ-QHni_i5AvTD5P9LLd_pwgIAdsbAlzSsh1HeuOB2f_govrw4jZGXrYSNq-4j3HP9olsGalBFrRAxn01dSxgK6C1PqQ0jsU5ctTc4F5kuY8bLkV0-hy0jl0uPtKo4T60dnWTCIgHL0pHJKp--_nosQps4fh2ufLW2SudeIgzZrLo1EATgxOCaCulLKkI92PSKpucMr9B0TI7RrBXZbb13JXmH6QrKOwwEROVwlISmgY3iov4GtU_0GvBs3ovGRddk2sG1tlapk-FkJKNaZsL_mgkS6bFtz0-wQHFUe7of-LRkwqagKxrpMzPspUff7k1TTkyQprroNDXjsTETAQMSLlisLFQzsmc1aeXTQqtlV1zVk-3CCN3DWyrnIFDHCveQe1smcMFeyCPQvgY4s-juQ8_y3mh_6cCFgaql7kfFWe4oGJzNMWhcxud38ly-y9us-LZEV_B4sgKyUxvbEO5KWwQApKZ6Syqod6GED8oWAgrzRKcDSbjJKKm5XRWa8G7P_OZQsFbLco']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        //execute post
        $result = curl_exec($ch);

        dd($result);
        return $result;
    }

    /* JWT AUTH
    //Cek Token sudah ada atau belum
    public function getAuthenticatedUser()
    {
        try {
            if (! $user = JWTAuth::parseToken()->authenticate()) {
                return response()->json(['user_not_found'], 404);
            }
        } catch (TokenExpiredException $e) {
            return response()->json(['token_expired'], $e->getStatusCode());
        } catch (TokenInvalidException $e) {
            return response()->json(['token_invalid'], $e->getStatusCode());
        } catch (JWTException $e) {

            return response()->json(['token_absent'], $e->getStatusCode());
        }
        // the token is valid and we have found the user via the sub claim
        return response()->json(compact('user'));
    }
    */

    // NUMPANG TEST ANJING
    public function autoPB(){
        $klikCon = 'api_igr';

        try {
            $mySqlPB = DB::connection($klikCon)->table('pb_status as s')
                ->join('pb_header as h', function($join){
                    $join->on('s.nopb','=','h.nopb');
                    $join->on('s.kdcabang','=','h.kdcabang');
                })
                ->where('s.status', 'READY')
                ->orderBy('s.nopb', 'asc')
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
            $iddevice = $PB->iddevice;
            $tglCarbon = Carbon::today();
            $tglNow = strtoupper(Carbon::now()->format('d-M-y'));
            $zona = 0;
            $ekspedisi = 0;
            $kodeWeb = "KlikIGR";

            /** CEK MEMBER ADA DI ORACLE? **/
            $cekMember = DB::connection($con)->table('tbmaster_customer')
                ->where('cus_kodemember', '=', $member)
                ->count();
            if ($cekMember == 0) {
                DB::connection($klikCon)->table('pb_status')
                    ->where('nopb', 'LIKE', $nopb)
                    ->update(['status' => 'TOLAK',
                        'keterangan' => "Member: $member Tidak Terdaftar di Database Cabang $kdCabang."
                    ]);
                continue;
            }
            /**             END           **/

            /** CEK PB SUDAH ADA DI ORACLE? **/
            $cekPB = DB::connection($con)->table('tbtr_obi_h h')
                ->where('h.obi_nopb', '=', $nopb)
                ->where('h.obi_kdMember', '=', $member)
                ->where('TO_CHAR(h.obi_tgltrans,\'dd-MON-yy\')', '=', $tglNow)
                ->count();
            if ($cekPB > 0) {
                DB::connection($klikCon)->table('pb_status')
                    ->where('nopb', 'LIKE', $nopb)
                    ->update(['status' => 'DONE']);

                continue;
            }
            /**             END             **/

            /** CREATE NO TRANSAKSI **/
            $noTrans = DB::connection($con)->table('tbtr_obi_h h')
                ->where('TO_CHAR(h.obi_tgltrans,\'dd-MON-yy\')', '=', $tglNow)
                ->count();
            $noTrans = $noTrans + 1;
            $noTrans = str_pad($noTrans, 5, "0", STR_PAD_LEFT);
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
                    $cekPLU = DB::connection($con)->table('tbmaster_prodmast')
                        ->where('prd_kodeigr', '=', $kdCabang)
                        ->where('prd_prdcd', '=', $plu)
                        ->count();

                    /** PLU TIDAK ADA DI PRODMAST **/
                    if ($cekPLU == 0) {
                        $totalItem = $totalItem - 1;
                        continue;
                    }

                    /** Cek TAG C Di ProdMast **/
                    $query = DB::connection($con)->table('tbmaster_prodmast')
                        ->select(DB::raw('nvl(prd_kodetag, \'-\') as "tag"'))
                        ->where('prd_kodeigr', '=', $kdCabang)
                        ->where('prd_prdcd', '=', $plu)
                        ->first();
                    $tag = $query->tag;
                    if ($tag == 'C') {
                        $totalItem = $totalItem - 1;
                        continue;
                    }

                    /** GET FRAC **/
                    $query = DB::connection($con)->table('tbmaster_prodmast')
                        ->select(DB::raw('NVL(prd_frac,1) as "frac"'))
                        ->where('prd_kodeigr', '=', $kdCabang)
                        ->where('prd_prdcd', '=', $plu)
                        ->first();
                    $frac = $query->frac;

                    /** GET MINJUAL **/
                    $query = DB::connection($con)->table('tbmaster_prodmast')
                        ->select(DB::raw('NVL(prd_minjual,1) as "minjual"'))
                        ->where('prd_kodeigr', '=', $kdCabang)
                        ->where('prd_prdcd', '=', $plu)
                        ->first();
                    $minJual = $query->minjual;

                    /** SET QTY **/
                    $qty = $qty * $frac;

                    /** SET HARGA **/
                    $harga = round($harga / $frac, 2);

                    /** CEK BARANG KENA PAJAK ATAU BUKAN **/
                    $cekBKP = DB::connection($con)->table('tbmaster_prodmast')
                        ->where('prd_prdcd', '=', $plu)
                        ->where('prd_flagbkp1', '=', 'Y')
                        ->where('prd_flagbkp2', '=', 'Y')
                        ->count();

                    /** PENENTUAN HARGA BARANG KENA PAJAK ATAU BUKAN**/
                    if ($cekBKP > 0) {
                        $dpp = round($harga / 1.1, 2);
                        $ppn = $harga - $dpp;
                        $totalHargaKnaPajak += ($item->harga * $item->qty);
                    } else {
                        $dpp = $harga;
                        $ppn = 0;
                        $totalHargaTnpPajak += ($item->harga * $item->qty);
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
                    ->where('TO_CHAR(amm_tglpb,\'dd-MON-yy\')', '=', $tglNow)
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
                                    THEN NVL(PWP_ALAMAT, ' ') || ' ' || NVL(PWP_KELURAHAN, ' ') || ' ' || NVL(PWP_KOTA, ' ') || ' ' || NVL(PWP_KODEPOS, ' ')
                                    ELSE NVL(CUS_ALAMATMEMBER1, ' ') || ' ' || NVL(CUS_ALAMATMEMBER4, ' ') || ' ' ||NVL(CUS_ALAMATMEMBER2, ' ') || ' ' || NVL(CUS_ALAMATMEMBER3, ' ')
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
                        ->where('TO_CHAR(pki_tglpb,\'dd-MON-yy\')', '=', $tglNow)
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
                $dppHargaKnaPajak = round($totalHargaKnaPajak / 1.1, 2);
                $ppnHargaKnaPajak = round($dppHargaKnaPajak * 0.1, 2);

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

                array_push($InputToH, $iObiH);

                if ($totalItem == 0) {
                    DB::rollback();

                    DB::connection($klikCon)->table('pb_status')
                        ->where('nopb', 'LIKE', $nopb)
                        ->update(['status' => 'TOLAK',
                            'keterangan' => "Semua PLU Ditolak."
                        ]);
                    continue;
                }


                /** INSERT DATA !!! **/
                if ($member == '40359') {
                    $con = $this->getSimConnection($kdCabang);
                }

                DB::connection($con)->table('tbtr_alamat_mm')->insert($InputToAMM);
                DB::connection($con)->table('pajak_kigr')->insert($InputToPKI);
                DB::connection($con)->table('tbtr_obi_d')->insert($InputToD);
                DB::connection($con)->table('tbhistory_obi_d')->insert($InputToHisD);
                DB::connection($con)->table('tbtr_obi_h')->insert($InputToH);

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
                    ->update(['status' => 'TOLAK',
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
	
	public function getPGConnection($igr_code){
        $con = config('pg_connection.'.$igr_code);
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

    public function cobaLogin(){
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

        return $token;
        
        // COBA GET PB
        /*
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

            // {"response_error_auth":{"status":-1,"message":"Sesi anda telah berakhir","machine_message":"Unauthenticated."}}
            dd($result);

        } catch (\Exception $e) {
            return 'FAILED';
        }
        */

        // COBA SET RESULT PB (IVAN)
        /*
        try {
            $url = $urlTmi . 'set_result_pb';

            $postData["po_number"] = '001/TMI/FF1234/6/2019';
            $postData["status_send_pb"] = 1;
            $postData["member_code"] = 'FF1234';
            $postData["branch_code"] = '35';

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

            dd($result);
        } catch (\Exception $e) {

            $response['code'] = 0;
            $response['message'] = 'FAILED SET_RESULT_PB';
            $response['error'] = "$e";
            return response()->json($response);
        }
        */
    }

    public function setPB(){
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
        $myCon = 'api_igr';
        
        try {
            $mySqlPB = DB::connection($myCon)->table('pb_status as s')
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

        //dd($mySqlPB);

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

                    //dd($postData);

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

                    //dd($result);

                    //close connection
                    curl_close($ch);

                    //UPDATE FLAG DITERIMA - JIKA BERHASIL
                    if (json_decode($result)->status == '1') {
                        DB::connection($myCon)->table('pb_status')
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

    public function setStatus(){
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
        $klikCon = 'api_igr';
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

        //dd($mySqlPB);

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
                        // echo "-err+$idTrans+$igr_code+SELECT+ORA-<br>";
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

                                if (date_diff($newTglStruk, Carbon::today())->d >= 7 && $newStatus = '7') {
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

                                //dd($postData);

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
                                //dd($result);

                                //close connection
                                curl_close($ch);
                            } catch (\Exception $e) {
                                $kdCabangError = $igr_code;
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
    }

    public function setReal(){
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

        //dd($mySqlPB);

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
                        // echo " -ERR+$idTrans+$igr_code+SELECT-- <br>";
                        $kdCabangError = $igr_code;
                        continue;
                    }

                    if (count($oraPB) != 0) {

                        $url = $urlTmi . 'update_stock_order';

                        $postData["order_number"] = $idTrans;
                        $postData["order"] = json_encode($oraPB);
                        //dd($postData);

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
                        //dd($result);

                        //close connection
                        curl_close($ch);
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

    public function getTransIgr(){
        $klikCon = 'tmi';

        try {
            $mySqlPB = DB::connection($klikCon)->table('transaction_igrs')
                //->where(DB::raw('date(created_at)'), '=', DB::raw('date(date_add(sysdate(), INTERVAL -1 DAY))'))
                ->whereRaw('date(created_at) > date(date_add(sysdate(), INTERVAL -7 DAY))')
                ->orderBy('id', 'asc')
                ->get();
        } catch (\Exception $e) {
            return "$e";
        }

        return json_encode($mySqlPB);
    }

    public function getMemberOMI(Request $request){
        $con = $this->getConnection($request->kode_igr);
        $response = [];

        try {
            $getMember = DB::connection($con)->table('tbmaster_tokoigr')
                ->selectRaw('UPPER(tko_kodecustomer) kode_member')
                ->whereRaw('UPPER(tko_kodeomi) = \'' . $request->kode_toko . '\'')
                ->where('tko_kodeigr', '=', $request->kode_igr)
                ->first();
			
			if (!empty($getMember)) {
                $response['code'] = 1;
                $response['message'] = 'OK';
                $response['kode_member'] = $getMember->kode_member;
            } else {
                $response['code'] = 0;
                $response['message'] = 'Not Found';
            }
        } catch (\Exception $e) {
            $response['code'] = 0;
            $response['message'] = 'Something Wrong';
        }

        return response()->json($response);
    }
	
	/* UPDATE STATUS KLIK*/
	public function realKLIKNew(Request $request) {
		$response = $this->realKlik($request->IGR, $request->tahun, $request->bulan, $request->hari, $request->hari2);
        return response()->json($response);
	}

	public function realKlik($kodeigr, $tahun, $bulan, $hari, $hari2) {
		$response = array();
		$klikCon = 'klikigr';
		$kdCabangError = '';
		
		try {
            $strQuery = '';
            $strQuery .= ' SELECT DISTINCT ';
            $strQuery .= '        h.kode_transaksi kode_transaksi, ';
            $strQuery .= '        h.kode_cabang kode_cabang, ';
            $strQuery .= '        h.tgl_transaksi tgl_transaksi, ';
            $strQuery .= '        h.status_id status_id, ';
            $strQuery .= '        h.no_pb no_pb, ';
            $strQuery .= '        o.nama_file nama_file ';
            $strQuery .= ' FROM transaction_headers as h ';
            $strQuery .= ' JOIN transaction_details as d ';
            $strQuery .= ' ON h.kode_transaksi = d.kode_transaksi ';
            $strQuery .= ' JOIN transaction_downloads as o ';
            $strQuery .= ' ON h.kode_transaksi = o.kode_transaksi ';
            $strQuery .= ' WHERE year(h.tgl_transaksi) = \'' . $tahun . '\' ';
			if ($bulan != 00) {
				$strQuery .= ' AND month(h.tgl_transaksi) = \'' . $bulan . '\' ';
			}
			if ($hari != 00 && $hari2 != 00) {
				$strQuery .= ' AND day(h.tgl_transaksi) >= \'' . $hari . '\' ';
				$strQuery .= ' AND day(h.tgl_transaksi) <= \'' . $hari2 . '\' ';
			}
			$strQuery .= ' AND ( ';
            $strQuery .= '      (h.status_id IN (1,2,3,4,5)) ';
			$strQuery .= '   OR (h.status_id IN (6,7,8,9) AND (d.qty_realisasi IS NULL OR d.dpp_amt IS NULL) AND (SELECT MAX(flag_paid) FROM payments WHERE trx_header_id = h.kode_transaksi) = 1) ';
			$strQuery .= '   OR (h.status_id IN (6,7,8) AND (h.tgl_struk IS NULL OR h.tgl_draftstruk IS NULL OR h.tgl_scanning IS NULL)) ';
			$strQuery .= '   OR (h.status_id IN (8) AND (SELECT SUM(COALESCE(ds.qty_realisasi,0)) FROM transaction_details ds WHERE ds.kode_transaksi = h.kode_transaksi) = 0) ';
			$strQuery .= '   OR (h.status_id IN (8) AND h.tgl_serahterima = \'0000-00-00 00:00:00\') ';
			// $strQuery .= '   OR (h.status_id IN (8) AND h.tgl_serahterima IS NULL) ';
			$strQuery .= '   OR (h.status_id IN (8) AND h.tgl_serahterima2 = \'0000-00-00 00:00:00\') ';
			// $strQuery .= '   OR (h.status_id IN (6,7) AND (SELECT payment_type_id FROM payments WHERE trx_header_id = h.kode_transaksi) = 8) ';
            // $strQuery .= '   OR (h.status_id IN (6) AND (SELECT shipping_id FROM payments WHERE trx_header_id = h.kode_transaksi) = 1) ';
            $strQuery .= ' ) ';
			if ($kodeigr != 'ALL') {
				$strQuery .= ' AND h.kode_cabang = \'' . $kodeigr . '\' ';
			} 
            $strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';

            $mySqlPB = DB::connection($klikCon)->select( DB::raw($strQuery));
        }
        catch (\Exception $e){
			$response['status'] = 'Error Get Data Klik';
            return $response;
        }
		
		if(count($mySqlPB) > 0) {
			$response ['jmlpb'] = count($mySqlPB);
			
            foreach ($mySqlPB as $PB) {
                $con = '0';
                $idTrans = $PB->kode_transaksi;
                $igr_code = $PB->kode_cabang;
                $status = $PB->status_id;

                $noPB = $PB->no_pb;

                if($noPB == '') {
                    $namafile = $PB->nama_file;
                    $tmp = explode('_', $namafile);
                    $namafile2 = $tmp[count($tmp) - 1];
                    $tmp = explode('.', $namafile2);
                    $noPB = str_replace('-', '/', $tmp[0]);    
                }

                $noPB = strtoupper($noPB);
                $noPB2 = strtoupper($noPB);
                $noPB = str_replace('/WEB', '', $noPB);
                $noPB = str_replace('/APP', '', $noPB);
                
                $keterangan = '';
                $ketAmbil = '';

                if ($kdCabangError == $igr_code){
                    continue;
                }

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
                            ->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $idTrans. '%\') ')
							->whereRaw('UPPER(obi_nopb) NOT LIKE UPPER(\'%SPI%\') ')
							->whereRaw("obi_kodeigr = '" . $igr_code . "' ")
                            ->first();
                    }
                    catch (\Exception $e){
                        $kdCabangError = $igr_code;
						$response['status'.$igr_code] = 'Error Get Data Oracle';
                        continue;
                    }
					
					if (!empty($oraPB)) {
					
						if ($oraPB->obi_freeongkir == 'T') {
                            $ketAmbil = 'Diambil';
                        } else {
                            $ketAmbil = 'Dikirim';
                        }
						
						$flagCOD = 0;
						if ($oraPB->obi_tipebayar == 'COD') {
							$flagCOD = 1;
						}

                        $newStatus = '0';
                        switch (substr($oraPB->obi_recid,0,1)) {
                            case '1' :                      // Siap Picking
                                $newStatus = '2'; 
                                $keterangan = 'Sedang Dikemas'; 
                                break;    // -> '2'
                            case '2' :                      // Siap Packing
                                $newStatus = '2'; 
                                $keterangan = 'Sedang Dikemas'; 
                                break;    // -> '2'
                            case '3' :                      // Siap Draft Struk
                                $newStatus = '3'; 
                                $keterangan = 'Pengemasan Selesai'; 
                                break;    // -> '3'
                            case '4' :                      // Konfirmasi Pembayaran
                                $newStatus = '4'; 
                                $keterangan = 'Menunggu Konfirmasi Pembayaran'; 
                                break;    // -> '4'
                            case '5' :                      // Siap Struk
                                $newStatus = '5'; 
                                $keterangan = 'Pembayaran Diterima'; 
								if ($flagCOD > 0) {
									$newStatus = '6'; 
									$keterangan = 'Pesanan Siap ' . $ketAmbil; 
								}
                                break;    // -> '5'
                            case '6' :                      // Selesai Struk
                                $newStatus = '6'; 
                                $keterangan = 'Pesanan Siap ' . $ketAmbil; 
								if ($flagCOD > 0) {
									if ($oraPB->obi_freeongkir != 'T') {
										$newStatus = '8'; 
										$keterangan = 'Pesanan Diterima oleh Customer'; 
									}
								}
                                break;    // -> '6'
                            case 'B' :                      // Transaksi Batal
                                $newStatus = '9'; 
                                $keterangan = 'Pesanan Dibatalkan, ' . $oraPB->obi_alasanbtl; 

                                break;    // -> '9'
                            case '7' :                      // Set Ongkir
                                $newStatus = '3'; 
                                $keterangan = 'Picking Selesai'; 
                                break;    // -> '3'
                            default :
                                $newStatus = '1';
                                $keterangan = 'Pesanan Diterima di KlikIndogrosir'; 
                        }

                        if (strpos($noPB2, 'APP') !== false) {
                            if ($newStatus == '4' || $newStatus == '5') {
                                $newStatus = '3';
                            }
                        }
						
						// UPDATE REALISASI, DPP dan PPN
						if ($newStatus == '6' || $newStatus == '7' || $newStatus == '8' || $newStatus == '9') {
							// COMMENT DL BIAR CEPET
							// $sukses = $this->updateRealiasi($klikCon, $con, $idTrans, $noPB, $newStatus);
						} 
						
						if ($status == '7' || $status == '8') {
							if ($newStatus != '9') {
								$newStatus = $status;
							}
						}
						
						// KLO COD, CEK LOG TBTR_DSP_SPI
						if ($flagCOD > 0) {
							$dataCOD = DB::connection($con)->table('tbtr_dsp_spi')
								->whereRaw('UPPER(dsp_nopb) LIKE UPPER(\'%' . $idTrans. '%\')')
								->whereRaw("dsp_status = 'STRUK'")
								->whereRaw("dsp_flagupdate = 'Y'")
								->count();
							if ($dataCOD > 0) {
								$newStatus = '8'; 
								$keterangan = 'Pesanan Diterima oleh Customer'; 
							}
						}
						
						// KLO SUDAH AMBIL DI TOKO
						if ($oraPB->obi_freeongkir == 'T') {
							if ($oraPB->obi_userambil != '') {
								$newStatus = '8'; 
								$keterangan = 'Pesanan Diterima oleh Customer'; 
							}
						}
						
						$sukses = true;
						if ($sukses) {
							try {
								DB::beginTransaction();
								
								if ($newStatus == '9') {
									DB::connection($klikCon)->table('transaction_headers')
										->where('kode_transaksi', '=', $idTrans)
										->update(['status_id' => $newStatus]);
								} else {
									DB::connection($klikCon)->table('transaction_headers')
										->where('kode_transaksi', '=', $idTrans)
										->whereRaw('status_id <> \'8\' ')
										->update(['status_id' => $newStatus]);
								}
								
								
								DB::connection($klikCon)->table('transaction_headers')
									->where('kode_transaksi', '=', $idTrans)
									->update(['shipping_fee' => $oraPB->obi_ekspedisi,
										'tgl_sendjalur' => $oraPB->obi_sendpick,
										'tgl_picking' => $oraPB->obi_selesaipick, 
										'tgl_scanning' => $oraPB->obi_selesaiscan,
										'tgl_draftstruk' => $oraPB->obi_draftstruk,
										'tgl_struk' => $oraPB->obi_tglstruk,
										'updated_at' => Carbon::now()]);
										
								if ($status == '7' || $status == '8') {										
									$dataSerahTerima = DB::connection($con)->table('tbtr_serahterima_ipp')
										->where('sti_noorder', '=', $idTrans)
										->where('sti_tipeproses', '=', DB::raw("'PICKUP'"))
										->first();

									if (!empty($dataSerahTerima)) {
										DB::connection($klikCon)->table('transaction_headers')
											->where('kode_transaksi', '=', $idTrans)
											->update(['tgl_serahterima' => $dataSerahTerima->sti_tglserahterima]);
									} else {
										DB::connection($klikCon)->table('transaction_headers')
											->where('kode_transaksi', '=', $idTrans)
											->update(['tgl_serahterima' => null]);
									}
									
									if ($oraPB->obi_trxidnew != '') {
										$dataSerahTerima = DB::connection($con)->table('tbtr_serahterima_ipp')
											->where('sti_noorder', '=', $oraPB->obi_trxidnew)
											->where('sti_tipeproses', '=', DB::raw("'PICKUP'"))
											->first();

										if (!empty($dataSerahTerima)) {
										
											DB::connection($klikCon)->table('transaction_headers')
												->where('kode_transaksi', '=', $idTrans)
												->update(['tgl_serahterima2' => $dataSerahTerima->sti_tglserahterima]);
										} else {
											DB::connection($klikCon)->table('transaction_headers')
												->where('kode_transaksi', '=', $idTrans)
												->update(['tgl_serahterima2' => null]);
										}
									} else {
										DB::connection($klikCon)->table('transaction_headers')
											->where('kode_transaksi', '=', $idTrans)
											->update(['tgl_serahterima2' => null]);
									}
								}
										
								if ($status != $newStatus) {
									DB::connection($klikCon)->table('log_status_order')
										->insert(['kode_cabang' => $igr_code,
											'kode_trans' => $idTrans,
											'status_sblm' => $status,
											'status' => $newStatus,
											'keterangan' => $keterangan,
											'created_at' => Carbon::now()]);
								}
								
								DB::commit();
							}
							catch (\Exception $e){
								$kdCabangError = $igr_code;
								DB::rollBack();
								continue;
							}
						}
                    }   
                }
            }
            $response['status'] = 'Done Update Status & Realisasi Klik';
			return $response;
        }
        else {
            $response['status'] = 'Transkasi tidak ditemukan';
            return $response;
        }
	}
	
	/* PUSH REFUND KLIK*/
	public function refundKLIKNew(Request $request) {
		$response = $this->refundKLIK($request->nopb);
		
		return response()->json($response);
	}
	
	public function refundKLIK($nopb) {
		$response = array();
		$klikCon = 'klikigr';
		$kdCabangError = '';
		$expDate = Carbon::today()->subDays(14);
		
		try {
            $strQuery = '';
            $strQuery .= ' SELECT DISTINCT ';
			$strQuery .= '        h.kode_transaksi kode_transaksi, ';
			$strQuery .= '        h.tgl_transaksi tgl_transaksi, ';
			$strQuery .= '        h.kode_cabang kode_cabang, ';
			$strQuery .= '        h.no_pb no_pb, h.status_id status_id ';
			$strQuery .= ' FROM transaction_headers as h ';
			$strQuery .= ' WHERE year(h.tgl_transaksi) >= \'2024\' ';
			// $strQuery .= '   AND date(h.tgl_transaksi) >= \''. $expDate . '\' ';
			$strQuery .= '   AND h.status_id IN (6,7,8,9) ';
			$strQuery .= "   AND h.kode_transaksi IN ('" . $nopb . "') ";
			$strQuery .= '   AND (SELECT payment_type_id FROM payments WHERE trx_header_id = h.kode_transaksi) <> 7 '; // TOP
			$strQuery .= '   AND (SELECT CASE WHEN payment_type_id = \'8\' AND poin_usage > 0 THEN 98 ELSE payment_type_id END FROM payments WHERE trx_header_id = h.kode_transaksi) <> 8 '; // COD
			$strQuery .= '   AND (SELECT MAX(flag_paid) FROM payments WHERE trx_header_id = h.kode_transaksi) = 1   '; // LUNAS
			$strQuery .= '   AND NOT EXISTS ( ';
			$strQuery .= '        SELECT r.trx_header_id ';
			$strQuery .= '        FROM refunds r ';
			$strQuery .= '        WHERE r.trx_header_id = h.kode_transaksi ';
			$strQuery .= '   ) ';
			$strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';
			
			$mySqlPB = DB::connection($klikCon)->select( DB::raw($strQuery));
		}
        catch (\Exception $e){
			$response['status'] = 'Error Get Data KLIK';
            return $response;
        }
		
		if(count($mySqlPB) > 0) {
			$response ['jmlpb'] = count($mySqlPB);
			
            foreach ($mySqlPB as $PB) {
                $con = '0';
                $idTrans = $PB->kode_transaksi;
                $igr_code = $PB->kode_cabang;
                $status = $PB->status_id;
				$noPB = $PB->no_pb;
				
				$noPB = strtoupper($noPB);
                $noPB = str_replace('/WEB', '', $noPB);
                $noPB = str_replace('/APP', '', $noPB);
				$noPB = $idTrans;
                
                if ($kdCabangError == $igr_code){
                    continue;
                }

                $con = $this->getConnection($igr_code);

                if ($con != '0') {
					try {
						// $urlRefund = env('URL_REFUND','-');
						$urlRefund = 'http://172.31.27.71/refund/';

						if ($urlRefund != '-') {
							$strQuery = "";
							
							if (in_array($igr_code, config('global_var.db_postgre'))) {
								
								$strQuery .= " SELECT CASE WHEN total_struk > 0 ";
								$strQuery .= "         THEN ";
								$strQuery .= "          CASE WHEN total_pay - total_struk < 0 ";
								$strQuery .= "           THEN 0 ";
								$strQuery .= "           ELSE ";
								$strQuery .= "            CASE WHEN MOD(total_pay - total_struk, 10) = 5 ";
								$strQuery .= "             THEN ROUND(total_pay - total_struk, 0) ";
								$strQuery .= "             ELSE ROUND(total_pay - total_struk, -1) ";
								$strQuery .= "            END ";
								$strQuery .= "          END ";
								$strQuery .= "         ELSE total_pay ";
								$strQuery .= "        END refund, ";
								$strQuery .= "        total_struk ";
								$strQuery .= " FROM ( ";
								$strQuery .= "  SELECT CASE WHEN total_pay < 0 THEN 0 ELSE total_pay END total_pay, ";
								$strQuery .= "         CASE WHEN status = 'B' ";
								$strQuery .= "          THEN 0 ";
								$strQuery .= "          ELSE ";
								$strQuery .= "           CASE WHEN (gross + dist_fee + admin_fee - cashback - kupon) < 0 ";
								$strQuery .= "            THEN 0 ";
								$strQuery .= "            ELSE ";
								$strQuery .= "             CASE WHEN MOD((gross + dist_fee + admin_fee - cashback - kupon), 10) = 5 ";
								$strQuery .= "              THEN ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "              ELSE ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "             END ";
								$strQuery .= "           END ";
								$strQuery .= "         END total_struk, ";
								$strQuery .= "         (gross + dist_fee + admin_fee - cashback - kupon) total_struk2 ";
								$strQuery .= "  FROM ( ";
								$strQuery .= "    SELECT ROUND((h.obi_realorder + h.obi_realppn), 0) gross, ";
								$strQuery .= "          COALESCE(h.obi_ekspedisi,0) dist_fee, ";
								$strQuery .= "          COALESCE(pay.admin_fee,0) admin_fee, ";
								$strQuery .= "          COALESCE(pro.cashback,0) cashback, ";
								$strQuery .= "          COALESCE(kpn.kupon,0) kupon, ";
								$strQuery .= "          CASE WHEN COALESCE(pay.tipe_bayar,'-') = 'COD-POIN' OR COALESCE(pay.tipe_bayar,'-') = 'POIN-COD' ";
								$strQuery .= "            OR COALESCE(pay.tipe_bayar,'-') = 'COD-SALDO' OR COALESCE(pay.tipe_bayar,'-') = 'SALDO-COD' ";
								$strQuery .= "            THEN COALESCE(pay.total,0) - COALESCE(pay.total_cod,0) ";
								$strQuery .= "            ELSE COALESCE(pay.total,0) ";
								$strQuery .= "          END total_pay, ";
								$strQuery .= "          pay.total_cod total_cod, ";
								$strQuery .= "          SUBSTR(h.obi_recid,1,1) status ";
								$strQuery .= "    FROM tbtr_obi_h h ";
								$strQuery .= "    LEFT JOIN tbtr_transaksi_va ON SUBSTR(obi_nopb, 1, POSITION('/' IN obi_nopb)-1) = tva_trxid AND obi_tglpb = tva_tglpb ";
								$strQuery .= "    JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM(admin_fee) admin_fee, SUM(total) total, ";
								$strQuery .= "             SUM(CASE WHEN tipe_bayar = 'COD' THEN total ELSE 0 END) total_cod, ";
								$strQuery .= "             STRING_AGG(TRIM(tipe_bayar), '-' ORDER BY tipe_bayar ASC) tipe_bayar ";
								$strQuery .= "      FROM payment_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pay ";
								$strQuery .= "    ON h.obi_kodeigr = pay.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pay.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pay.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pay.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (COALESCE(cashback_real, 0)) cashback ";
								$strQuery .= "      FROM promo_klikigr ";
								$strQuery .= "      WHERE (tipe_promo = 'CASHBACK' OR tipe_promo = 'BUNDLING') ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pro ";
								$strQuery .= "    ON h.obi_kodeigr = pro.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pro.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pro.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pro.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (nilai_kupon) kupon ";
								$strQuery .= "      FROM kupon_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) kpn ";
								$strQuery .= "    ON h.obi_kodeigr = kpn.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = kpn.kode_member ";
								$strQuery .= "    AND h.obi_nopb = kpn.no_pb ";
								$strQuery .= "    AND h.obi_notrans = kpn.no_trans ";
								$strQuery .= "    WHERE UPPER(h.obi_nopb) LIKE UPPER('%" . $noPB. "%') ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'COD' ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'TOP' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%TMI%' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%COR%' ";
								$strQuery .= "    AND COALESCE(tva_bank, 'TRF') = 'TRF' ";
								$strQuery .= "    AND ( ";
								$strQuery .= "     (SUBSTR(h.obi_recid,1,1) = '6' AND COALESCE(h.obi_realorder,0) > 0) ";
								$strQuery .= "     OR SUBSTR(h.obi_recid,1,1) = 'B' ";
								$strQuery .= "    ) ";
								$strQuery .= "  ) trans1 ";
								$strQuery .= " ) trans2 ";
								
							} else {
								
								$strQuery .= " SELECT CASE WHEN total_struk > 0 ";
								$strQuery .= "         THEN ";
								$strQuery .= "          CASE WHEN total_pay - total_struk < 0  ";
								$strQuery .= "           THEN 0 ";
								$strQuery .= "           ELSE  ";
								$strQuery .= "            CASE WHEN MOD(total_pay - total_struk, 10) = 5 ";
								$strQuery .= "             THEN ROUND(total_pay - total_struk, 0) ";
								$strQuery .= "             ELSE ROUND(total_pay - total_struk, -1) ";
								$strQuery .= "            END ";
								$strQuery .= "          END ";
								$strQuery .= "         ELSE total_pay ";
								$strQuery .= "        END refund, ";
								$strQuery .= "        total_struk ";
								$strQuery .= " FROM ( ";
								$strQuery .= "  SELECT CASE WHEN total_pay < 0 THEN 0 ELSE total_pay END total_pay, ";
								$strQuery .= "         CASE WHEN status = 'B' ";
								$strQuery .= "          THEN 0 ";
								$strQuery .= "          ELSE ";
								$strQuery .= "           CASE WHEN (gross + dist_fee + admin_fee - cashback - kupon) < 0 ";
								$strQuery .= "            THEN 0 ";
								$strQuery .= "            ELSE ";
								$strQuery .= "             CASE WHEN MOD((gross + dist_fee + admin_fee - cashback - kupon), 10) = 5 ";
								$strQuery .= "              THEN ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "              ELSE ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "             END ";
								$strQuery .= "           END ";
								$strQuery .= "         END total_struk, ";
								$strQuery .= "         (gross + dist_fee + admin_fee - cashback - kupon) total_struk2 ";
								$strQuery .= "  FROM ( ";
								$strQuery .= "    SELECT ROUND((h.obi_realorder + h.obi_realppn), 0) gross, ";
								$strQuery .= "          COALESCE(h.obi_ekspedisi,0) dist_fee, ";
								$strQuery .= "          COALESCE(pay.admin_fee,0) admin_fee, ";
								$strQuery .= "          COALESCE(pro.cashback,0) cashback, ";
								$strQuery .= "          COALESCE(kpn.kupon,0) kupon, ";
								$strQuery .= "          CASE WHEN COALESCE(pay.tipe_bayar,'-') = 'COD-POIN' OR COALESCE(pay.tipe_bayar,'-') = 'COD-SALDO' ";
								$strQuery .= "            OR COALESCE(pay.tipe_bayar,'-') = 'POIN-COD' OR COALESCE(pay.tipe_bayar,'-') = 'SALDO-COD' ";
								$strQuery .= "            THEN COALESCE(pay.total,0) - COALESCE(pay.total_cod,0) ";
								$strQuery .= "            ELSE COALESCE(pay.total,0) ";
								$strQuery .= "          END total_pay, ";
								$strQuery .= "          pay.total_cod total_cod, ";
								$strQuery .= "          SUBSTR(h.obi_recid,1,1) status ";
								$strQuery .= "    FROM tbtr_obi_h h ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM(admin_fee) admin_fee, SUM(total) total, ";
								$strQuery .= "             SUM(CASE WHEN tipe_bayar = 'COD' THEN total ELSE 0 END) total_cod, ";
								$strQuery .= "             LISTAGG(TRIM(tipe_bayar),'-') WITHIN GROUP (ORDER BY tipe_bayar ASC) tipe_bayar ";
								$strQuery .= "      FROM payment_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pay ";
								$strQuery .= "    ON h.obi_kodeigr = pay.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pay.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pay.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pay.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (COALESCE(cashback_real, 0)) cashback ";
								$strQuery .= "      FROM promo_klikigr ";
								$strQuery .= "      WHERE (tipe_promo = 'CASHBACK' OR tipe_promo = 'BUNDLING') ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pro ";
								$strQuery .= "    ON h.obi_kodeigr = pro.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pro.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pro.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pro.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (nilai_kupon) kupon ";
								$strQuery .= "      FROM kupon_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) kpn ";
								$strQuery .= "    ON h.obi_kodeigr = kpn.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = kpn.kode_member ";
								$strQuery .= "    AND h.obi_nopb = kpn.no_pb ";
								$strQuery .= "    AND h.obi_notrans = kpn.no_trans ";
								$strQuery .= "    WHERE UPPER(h.obi_nopb) LIKE UPPER('%" . $noPB. "%') ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'COD' ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'TOP' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%TMI%' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%COR%' ";
								$strQuery .= "    AND ( ";
								$strQuery .= "     (SUBSTR(h.obi_recid,1,1) = '6' AND COALESCE(h.obi_realorder,0) > 0) ";
								$strQuery .= "     OR SUBSTR(h.obi_recid,1,1) = 'B' ";
								$strQuery .= "    ) ";
								$strQuery .= "  ) trans1 ";
								$strQuery .= " ) trans2 ";
							}
							
							$dtPB = DB::connection($con)->select( DB::raw($strQuery));
							if (count($dtPB) > 0) {
								if ($dtPB[0]->refund > 100) {
									$url = $urlRefund . 'jobgetrefund';
									$param = '?kode=' . $idTrans . '&nominal_refund=' . $dtPB[0]->refund . '&nominal_struk=' . $dtPB[0]->total_struk;
									
									$url = $url . $param;                                                
									$ch = curl_init($url);
									curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
									curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
									curl_setopt($ch, CURLOPT_TIMEOUT, 10);
									curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
									curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
									curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

									//execute post
									try {
										$result = curl_exec($ch);
									}
									catch (\Exception $e){
										$result = $e->getMessages();
									}

									//close connection
									curl_close($ch);

									//Insert log_jobgetrefund
									DB::connection('api_igr')->table('log_jobgetrefund')
										->insert([
											'kodeigr' => $igr_code,
											'notrans' => $idTrans,
											'url' => 'MANUAL_KLIK - ' . $urlRefund,
											'param' => $param,
											'response' => $result,
											'created_at' => Carbon::now()]);
								}
							}
						}
					}
					catch (\Exception $e) {
						$kdCabangError = $igr_code;
						continue;
					}
                }
            }
            $response['status'] = 'Done Push Refund KLIK';
			return $response;
        }
        else {
            $response['status'] = 'Data Refund Sudah Masuk';
            return $response;
        }
	}
	
	
	/* UPDATE STATUS SPI */
	public function realSPINew(Request $request) {
		$response = $this->realSPI($request->IGR, $request->tahun, $request->bulan, $request->hari, $request->hari2);
		
		return response()->json($response);
	}

	public function realSPI($kodeigr, $tahun, $bulan, $hari, $hari2) {
		$response = array();
		$klikCon = 'spi';
		$kdCabangError = '';
		
		try {
            $strQuery = '';
            $strQuery .= ' SELECT DISTINCT ';
            $strQuery .= '        h.kode_transaksi kode_transaksi, ';
            $strQuery .= '        COALESCE(spi_kodeigr, h.kode_cabang) kode_cabang, ';
			$strQuery .= '        h.tgl_transaksi tgl_transaksi, ';
            $strQuery .= '        h.status_id status_id, ';
            $strQuery .= '        h.no_pb no_pb, ';
            $strQuery .= '        o.nama_file nama_file ';
            $strQuery .= ' FROM transaction_headers as h ';
            $strQuery .= ' JOIN transaction_details as d ';
            $strQuery .= ' ON h.kode_transaksi = d.kode_transaksi ';
            $strQuery .= ' JOIN transaction_downloads as o ';
            $strQuery .= ' ON h.kode_transaksi = o.kode_transaksi ';
			$strQuery .= ' LEFT JOIN master_spi ';
            $strQuery .= ' ON h.kode_cabang = spi_kodespi AND DATE(date_open) > DATE(sysdate()) ';
            $strQuery .= ' WHERE year(h.tgl_transaksi) = \'' . $tahun . '\' ';
			if ($bulan != 00) {
				$strQuery .= ' AND month(h.tgl_transaksi) = \'' . $bulan . '\' ';
			}
			if ($hari != 00 && $hari2 != 00) {
				$strQuery .= ' AND day(h.tgl_transaksi) >= \'' . $hari . '\' ';
				$strQuery .= ' AND day(h.tgl_transaksi) <= \'' . $hari2 . '\' ';
			}
			$strQuery .= ' AND ( ';
			$strQuery .= '      (h.status_id IN (1,2,3,4,5)) ';
			$strQuery .= '   OR (h.status_id IN (6,7,8,9) AND (d.qty_realisasi IS NULL OR d.dpp_amt IS NULL) AND (SELECT MAX(flag_paid) FROM payments WHERE trx_header_id = h.kode_transaksi) = 1) ';
			$strQuery .= '   OR (h.status_id IN (6,7,8) AND (h.tgl_struk IS NULL OR h.tgl_draftstruk IS NULL)) ';
			$strQuery .= '   OR (h.status_id IN (8) AND (SELECT SUM(ds.qty_realisasi) FROM transaction_details ds WHERE ds.kode_transaksi = h.kode_transaksi) = 0) ';
			// $strQuery .= '   OR (h.status_id IN (6,7) AND (SELECT payment_type_id FROM payments WHERE trx_header_id = h.kode_transaksi) = 8) ';
            // $strQuery .= '   OR (h.status_id IN (6) AND (SELECT shipping_id FROM payments WHERE trx_header_id = h.kode_transaksi) = 1) ';
			$strQuery .= ' ) ';
			if ($kodeigr != 'ALL') {
				$strQuery .= ' AND h.kode_cabang = \'' . $kodeigr . '\' ';
			} 
			$strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';
			
			$mySqlPB = DB::connection($klikCon)->select( DB::raw($strQuery));
		}
        catch (\Exception $e){
			$response['status'] = 'Error Get Data SPI';
            return $response;
        }
		
		if(count($mySqlPB) > 0) {
			$response ['jmlpb'] = count($mySqlPB);
			
            foreach ($mySqlPB as $PB) {
                $con = '0';
                $idTrans = $PB->kode_transaksi;
                $igr_code = $PB->kode_cabang;
                $status = $PB->status_id;

                $noPB = $PB->no_pb;

                if($noPB == '') {
                    $namafile = $PB->nama_file;
                    $tmp = explode('_', $namafile);
                    $namafile2 = $tmp[count($tmp) - 1];
                    $tmp = explode('.', $namafile2);
                    $noPB = str_replace('-', '/', $tmp[0]);    
                }

                $noPB = strtoupper($noPB);
                $noPB2 = strtoupper($noPB);
                $noPB = str_replace('/WEB', '', $noPB);
                $noPB = str_replace('/APP', '', $noPB);
                
                $keterangan = '';
                $ketAmbil = '';

                if ($kdCabangError == $igr_code){
                    continue;
                }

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
                            ->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $idTrans. '%\') ')
							->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%SPI%\') ')
							->whereRaw("obi_kodeigr = '" . $igr_code . "' ")
                            ->first();
							
						$dataSerahTerima = DB::connection($con)->table('tbtr_obi_h')
						    ->select(DB::raw("CASE WHEN obi_freeongkir = 'T' 
							                   THEN COALESCE(obi_tglambil, obi_tglstruk)
											   ELSE 
											    CASE WHEN TRUNC(obi_draftstruk) <= (SELECT MIN(sti_create_dt) FROM tbtr_serahterima_ipp)
										         THEN obi_tglstruk 
												 ELSE sti_tglserahterima
												END 
											  END tglserahterima"))
							->leftJoin('tbtr_serahterima_ipp', function ($join) {
                                        $join->on('sti_codpaymentcode', '=', 'obi_nopb');
                                        $join->on('sti_tipeproses', '=', DB::raw("'PICKUP'"));
                                    })
							->whereRaw('UPPER(obi_nopb) LIKE UPPER(\'%' . $idTrans. '%\') ')
							->first();
							
						if (!empty($dataSerahTerima)) {
							$tglSerahTerima = $dataSerahTerima->tglserahterima;
						} else {
							$tglSerahTerima = '';
						}
                    }
                    catch (\Exception $e){
                        $kdCabangError = $igr_code;
						$response['status'.$igr_code] = 'Error Get Data Oracle';
                        continue;
                    }
					
					if (!empty($oraPB)) {
						if ($oraPB->obi_freeongkir == 'T') {
                            $ketAmbil = 'Diambil';
                        } else {
                            $ketAmbil = 'Dikirim';
                        }
						
						$flagCOD = 0;
						if ($oraPB->obi_tipebayar == 'COD') {
							$flagCOD = 1;
						}

                        $newStatus = '0';
                        switch (substr($oraPB->obi_recid,0,1)) {
                            case '1' :                      // Siap Picking
                                $newStatus = '2'; 
                                $keterangan = 'Sedang Dikemas'; 
                                break;    // -> '2'
                            case '2' :                      // Siap Packing
                                $newStatus = '2'; 
                                $keterangan = 'Sedang Dikemas'; 
                                break;    // -> '2'
                            case '3' :                      // Siap Draft Struk
                                $newStatus = '3'; 
                                $keterangan = 'Pengemasan Selesai'; 
                                break;    // -> '3'
                            case '4' :                      // Konfirmasi Pembayaran
                                $newStatus = '4'; 
                                $keterangan = 'Menunggu Konfirmasi Pembayaran'; 
                                break;    // -> '4'
                            case '5' :                      // Siap Struk
                                $newStatus = '5'; 
                                $keterangan = 'Pembayaran Diterima'; 
								if ($flagCOD > 0) {
									$newStatus = '6'; 
									$keterangan = 'Pesanan Siap ' . $ketAmbil; 
								}
                                break;    // -> '5'
                            case '6' :                      // Selesai Struk
                                $newStatus = '6'; 
                                $keterangan = 'Pesanan Siap ' . $ketAmbil; 
								if ($flagCOD > 0) {
									$newStatus = '8'; 
									$keterangan = 'Pesanan Diterima oleh Customer'; 
								}
                                break;    // -> '6'
                            case 'B' :                      // Transaksi Batal
                                $newStatus = '9'; 
                                $keterangan = 'Pesanan Dibatalkan, ' . $oraPB->obi_alasanbtl; 

                                break;    // -> '9'
                            case '7' :                      // Set Ongkir
                                $newStatus = '3'; 
                                $keterangan = 'Picking Selesai'; 
                                break;    // -> '3'
                            default :
                                $newStatus = '1';
                                $keterangan = 'Pesanan Diterima di KlikIndogrosir'; 
                        }

                        if (strpos($noPB2, 'APP') !== false) {
                            if ($newStatus == '4' || $newStatus == '5') {
                                $newStatus = '3';
                            }
                        }
						
						// UPDATE REALISASI, DPP dan PPN
						if ($newStatus == '6' || $newStatus == '7' || $newStatus == '8' || $newStatus == '9') {
							$sukses = $this->updateRealiasi($klikCon, $con, $idTrans, $noPB, $newStatus);
						} 
						
						if (true) {
							$sukses = true;
                            if ($sukses) {
                                try {
                                    if ($status == '7' || $status == '8') {
                                        if ($newStatus != '9') {
											$newStatus = $status;
										}
                                    }

                                    DB::beginTransaction();
                                    DB::connection($klikCon)->table('transaction_headers')
                                        ->where('kode_transaksi', '=', $idTrans)
										->whereRaw('status_id <> \'8\' ')
                                        ->update(['status_id' => $newStatus,
                                            'shipping_fee' => $oraPB->obi_ekspedisi,
                                            'tgl_picking' => $oraPB->obi_selesaipick, 
											'tgl_draftstruk' => $oraPB->obi_draftstruk,
											'tgl_struk' => $oraPB->obi_tglstruk,
											'updated_at' => Carbon::now()]);
											
									if ($status != $newStatus) {
										DB::connection($klikCon)->table('log_status_order')
											->insert(['kode_cabang' => $igr_code,
												'kode_trans' => $idTrans,
												'status_sblm' => $status,
												'status' => $newStatus,
												'keterangan' => $keterangan,
												'created_at' => Carbon::now()]);
									}
									
                                    DB::commit();
                                }
                                catch (\Exception $e){
                                    $kdCabangError = $igr_code;
                                    DB::rollBack();
                                    continue;
                                }
                            }
                        }
                    }   
                }
            }
            $response['status'] = 'Done Update Status & Realisasi SPI';
			return $response;
        }
        else {
            $response['status'] = 'Transkasi tidak ditemukan';
            return $response;
        }
	}
	
	
	/* PUSH REFUND SPI */
	public function refundSPINew(Request $request) {
		$response = $this->refundSPI($request->nopb);
		
		return response()->json($response);
	}
	
	public function refundSPI($nopb) {
		$response = array();
		$klikCon = 'spi';
		$kdCabangError = '';
		$expDate = Carbon::today()->subDays(14);
		
		try {
            $strQuery = '';
            $strQuery .= ' SELECT DISTINCT ';
			$strQuery .= '        h.kode_transaksi kode_transaksi, ';
			$strQuery .= '        h.tgl_transaksi tgl_transaksi, ';
			$strQuery .= '        h.kode_cabang kode_cabang, ';
			$strQuery .= '        h.no_pb no_pb, h.status_id status_id ';
			$strQuery .= ' FROM transaction_headers as h ';
			$strQuery .= ' WHERE year(h.tgl_transaksi) >= \'2024\' ';
			// $strQuery .= '   AND date(h.tgl_transaksi) >= \''. $expDate . '\' ';
			$strQuery .= '   AND h.status_id IN (6,7,8,9) ';
			$strQuery .= "   AND h.kode_transaksi IN ('" . $nopb . "') ";
			$strQuery .= '   AND (SELECT payment_type_id FROM payments WHERE trx_header_id = h.kode_transaksi) <> 7 '; // TOP
			$strQuery .= '   AND (SELECT CASE WHEN payment_type_id = \'8\' AND poin_usage > 0 THEN 98 ELSE payment_type_id END FROM payments WHERE trx_header_id = h.kode_transaksi) <> 8 '; // COD
			$strQuery .= '   AND (SELECT MAX(flag_paid) FROM payments WHERE trx_header_id = h.kode_transaksi) = 1   '; // LUNAS
			$strQuery .= '   AND NOT EXISTS ( ';
			$strQuery .= '        SELECT r.trx_header_id ';
			$strQuery .= '        FROM refunds r ';
			$strQuery .= '        WHERE r.trx_header_id = h.kode_transaksi ';
			$strQuery .= '   ) ';
			$strQuery .= ' ORDER BY h.kode_cabang ASC, h.kode_transaksi ASC ';
			
			$mySqlPB = DB::connection($klikCon)->select( DB::raw($strQuery));
		}
        catch (\Exception $e){
			$response['status'] = 'Error Get Data SPI';
            return $response;
        }
		
		if(count($mySqlPB) > 0) {
			$response ['jmlpb'] = count($mySqlPB);
			
            foreach ($mySqlPB as $PB) {
                $con = '0';
                $idTrans = $PB->kode_transaksi;
                $igr_code = $PB->kode_cabang;
                $status = $PB->status_id;
				$noPB = $PB->no_pb;
				
				$noPB = strtoupper($noPB);
                $noPB = str_replace('/WEB', '', $noPB);
                $noPB = str_replace('/APP', '', $noPB);
                
                if ($kdCabangError == $igr_code){
                    continue;
                }

				$con = $this->getConnection($igr_code);
				
				if ($con != '0') {
					try {
						// $urlRefund = env('URL_REFUND','-');
						$urlRefund = 'http://172.31.66.34/refund/';
						
						if ($urlRefund != '-') {
							$strQuery = "";
							
							if (in_array($igr_code, config('global_var.db_postgre'))) {
								
								$strQuery .= " SELECT CASE WHEN total_struk > 0 ";
								$strQuery .= "         THEN ";
								$strQuery .= "          CASE WHEN total_pay - total_struk < 0 ";
								$strQuery .= "           THEN 0 ";
								$strQuery .= "           ELSE ";
								$strQuery .= "            CASE WHEN MOD(total_pay - total_struk, 10) = 5 ";
								$strQuery .= "             THEN ROUND(total_pay - total_struk, 0) ";
								$strQuery .= "             ELSE ROUND(total_pay - total_struk, -1) ";
								$strQuery .= "            END ";
								$strQuery .= "          END ";
								$strQuery .= "         ELSE total_pay ";
								$strQuery .= "        END refund, ";
								$strQuery .= "        total_struk ";
								$strQuery .= " FROM ( ";
								$strQuery .= "  SELECT CASE WHEN total_pay < 0 THEN 0 ELSE total_pay END total_pay, ";
								$strQuery .= "         CASE WHEN status = 'B' ";
								$strQuery .= "          THEN 0 ";
								$strQuery .= "          ELSE ";
								$strQuery .= "           CASE WHEN (gross + dist_fee + admin_fee - cashback - kupon) < 0 ";
								$strQuery .= "            THEN 0 ";
								$strQuery .= "            ELSE ";
								$strQuery .= "             CASE WHEN MOD((gross + dist_fee + admin_fee - cashback - kupon), 10) = 5 ";
								$strQuery .= "              THEN ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "              ELSE ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "             END ";
								$strQuery .= "           END ";
								$strQuery .= "         END total_struk, ";
								$strQuery .= "         (gross + dist_fee + admin_fee - cashback - kupon) total_struk2 ";
								$strQuery .= "  FROM ( ";
								$strQuery .= "    SELECT ROUND((h.obi_realorder + h.obi_realppn), 0) gross, ";
								$strQuery .= "          COALESCE(h.obi_ekspedisi,0) dist_fee, ";
								$strQuery .= "          COALESCE(pay.admin_fee,0) admin_fee, ";
								$strQuery .= "          COALESCE(pro.cashback,0) cashback, ";
								$strQuery .= "          COALESCE(kpn.kupon,0) kupon, ";
								$strQuery .= "          CASE WHEN COALESCE(pay.tipe_bayar,'-') = 'COD-POIN' OR COALESCE(pay.tipe_bayar,'-') = 'COD-SALDO' ";
								$strQuery .= "            OR COALESCE(pay.tipe_bayar,'-') = 'POIN-COD' OR COALESCE(pay.tipe_bayar,'-') = 'SALDO-COD' ";
								$strQuery .= "            THEN COALESCE(pay.total,0) - COALESCE(pay.total_cod,0) ";
								$strQuery .= "            ELSE COALESCE(pay.total,0) ";
								$strQuery .= "          END total_pay, ";
								$strQuery .= "          pay.total_cod total_cod, ";
								$strQuery .= "          SUBSTR(h.obi_recid,1,1) status ";
								$strQuery .= "    FROM tbtr_obi_h h ";
								$strQuery .= "    JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM(admin_fee) admin_fee, SUM(total) total, ";
								$strQuery .= "             SUM(CASE WHEN tipe_bayar = 'COD' THEN total ELSE 0 END) total_cod, ";
								$strQuery .= "             STRING_AGG(TRIM(tipe_bayar), '-' ORDER BY tipe_bayar ASC) tipe_bayar ";
								$strQuery .= "      FROM payment_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pay ";
								$strQuery .= "    ON h.obi_kodeigr = pay.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pay.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pay.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pay.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (COALESCE(cashback_real, 0)) cashback ";
								$strQuery .= "      FROM promo_klikigr ";
								$strQuery .= "      WHERE (tipe_promo = 'CASHBACK' OR tipe_promo = 'BUNDLING') ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pro ";
								$strQuery .= "    ON h.obi_kodeigr = pro.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pro.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pro.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pro.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (nilai_kupon) kupon ";
								$strQuery .= "      FROM kupon_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) kpn ";
								$strQuery .= "    ON h.obi_kodeigr = kpn.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = kpn.kode_member ";
								$strQuery .= "    AND h.obi_nopb = kpn.no_pb ";
								$strQuery .= "    AND h.obi_notrans = kpn.no_trans ";
								$strQuery .= "    WHERE UPPER(h.obi_nopb) LIKE UPPER('%" . $noPB. "%') ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'COD' ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'TOP' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%TMI%' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%COR%' ";
								$strQuery .= "    AND ( ";
								$strQuery .= "     (SUBSTR(h.obi_recid,1,1) = '6' AND COALESCE(h.obi_realorder,0) > 0) ";
								$strQuery .= "     OR SUBSTR(h.obi_recid,1,1) = 'B' ";
								$strQuery .= "    ) ";
								$strQuery .= "  ) trans1 ";
								$strQuery .= " ) trans2 ";
								
							} else {
								
								$strQuery .= " SELECT CASE WHEN total_struk > 0 ";
								$strQuery .= "         THEN ";
								$strQuery .= "          CASE WHEN total_pay - total_struk < 0  ";
								$strQuery .= "           THEN 0 ";
								$strQuery .= "           ELSE  ";
								$strQuery .= "            CASE WHEN MOD(total_pay - total_struk, 10) = 5 ";
								$strQuery .= "             THEN ROUND(total_pay - total_struk, 0) ";
								$strQuery .= "             ELSE ROUND(total_pay - total_struk, -1) ";
								$strQuery .= "            END ";
								$strQuery .= "          END ";
								$strQuery .= "         ELSE total_pay ";
								$strQuery .= "        END refund, ";
								$strQuery .= "        total_struk ";
								$strQuery .= " FROM ( ";
								$strQuery .= "  SELECT CASE WHEN total_pay < 0 THEN 0 ELSE total_pay END total_pay, ";
								$strQuery .= "         CASE WHEN status = 'B' ";
								$strQuery .= "          THEN 0 ";
								$strQuery .= "          ELSE ";
								$strQuery .= "           CASE WHEN (gross + dist_fee + admin_fee - cashback - kupon) < 0 ";
								$strQuery .= "            THEN 0 ";
								$strQuery .= "            ELSE ";
								$strQuery .= "             CASE WHEN MOD((gross + dist_fee + admin_fee - cashback - kupon), 10) = 5 ";
								$strQuery .= "              THEN ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "              ELSE ROUND((gross + dist_fee + admin_fee - cashback - kupon), 0) ";
								$strQuery .= "             END ";
								$strQuery .= "           END ";
								$strQuery .= "         END total_struk, ";
								$strQuery .= "         (gross + dist_fee + admin_fee - cashback - kupon) total_struk2 ";
								$strQuery .= "  FROM ( ";
								$strQuery .= "    SELECT ROUND((h.obi_realorder + h.obi_realppn), 0) gross, ";
								$strQuery .= "          COALESCE(h.obi_ekspedisi,0) dist_fee, ";
								$strQuery .= "          COALESCE(pay.admin_fee,0) admin_fee, ";
								$strQuery .= "          COALESCE(pro.cashback,0) cashback, ";
								$strQuery .= "          COALESCE(kpn.kupon,0) kupon, ";
								$strQuery .= "          CASE WHEN COALESCE(pay.tipe_bayar,'-') = 'COD-POIN' OR COALESCE(pay.tipe_bayar,'-') = 'COD-SALDO' ";
								$strQuery .= "            OR COALESCE(pay.tipe_bayar,'-') = 'POIN-COD' OR COALESCE(pay.tipe_bayar,'-') = 'SALDO-COD' ";
								$strQuery .= "            THEN COALESCE(pay.total,0) - COALESCE(pay.total_cod,0) ";
								$strQuery .= "            ELSE COALESCE(pay.total,0) ";
								$strQuery .= "          END total_pay, ";
								$strQuery .= "          pay.total_cod total_cod, ";
								$strQuery .= "          SUBSTR(h.obi_recid,1,1) status ";
								$strQuery .= "    FROM tbtr_obi_h h ";
								$strQuery .= "    JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM(admin_fee) admin_fee, SUM(total) total, ";
								$strQuery .= "             SUM(CASE WHEN tipe_bayar = 'COD' THEN total ELSE 0 END) total_cod, ";
								$strQuery .= "             LISTAGG(TRIM(tipe_bayar),'-') WITHIN GROUP (ORDER BY tipe_bayar ASC) tipe_bayar ";
								$strQuery .= "      FROM payment_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pay ";
								$strQuery .= "    ON h.obi_kodeigr = pay.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pay.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pay.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pay.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (COALESCE(cashback_real, 0)) cashback ";
								$strQuery .= "      FROM promo_klikigr ";
								$strQuery .= "      WHERE (tipe_promo = 'CASHBACK' OR tipe_promo = 'BUNDLING') ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) pro ";
								$strQuery .= "    ON h.obi_kodeigr = pro.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = pro.kode_member ";
								$strQuery .= "    AND h.obi_nopb = pro.no_pb ";
								$strQuery .= "    AND h.obi_notrans = pro.no_trans ";
								$strQuery .= "    LEFT JOIN ( ";
								$strQuery .= "      SELECT kode_igr, kode_member, no_pb, no_trans, SUM (nilai_kupon) kupon ";
								$strQuery .= "      FROM kupon_klikigr ";
								$strQuery .= "      GROUP BY kode_igr, kode_member, no_pb, no_trans ";
								$strQuery .= "    ) kpn ";
								$strQuery .= "    ON h.obi_kodeigr = kpn.kode_igr ";
								$strQuery .= "    AND h.obi_kdmember = kpn.kode_member ";
								$strQuery .= "    AND h.obi_nopb = kpn.no_pb ";
								$strQuery .= "    AND h.obi_notrans = kpn.no_trans ";
								$strQuery .= "    WHERE UPPER(h.obi_nopb) LIKE UPPER('%" . $noPB. "%') ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'COD' ";
								$strQuery .= "    AND UPPER(pay.tipe_bayar) <> 'TOP' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%TMI%' ";
								$strQuery .= "    AND UPPER(h.obi_nopb) NOT LIKE '%COR%' ";
								$strQuery .= "    AND ( ";
								$strQuery .= "     (SUBSTR(h.obi_recid,1,1) = '6' AND COALESCE(h.obi_realorder,0) > 0) ";
								$strQuery .= "     OR SUBSTR(h.obi_recid,1,1) = 'B' ";
								$strQuery .= "    ) ";
								$strQuery .= "  ) trans1 ";
								$strQuery .= " ) trans2 ";
							}
							
							$dtPB = DB::connection($con)->select( DB::raw($strQuery));
							
							if (count($dtPB) > 0) {
								if ($dtPB[0]->refund > 100) {
									$url = $urlRefund . 'jobgetrefund';
									$param = '?kode=' . $idTrans . '&nominal_refund=' . $dtPB[0]->refund . '&nominal_struk=' . $dtPB[0]->total_struk;
									
									$url = $url . $param;                                                
									$ch = curl_init($url);
									curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
									curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
									curl_setopt($ch, CURLOPT_TIMEOUT, 10);
									curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
									curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
									curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

									//execute post
									try {
										$result = curl_exec($ch);
									}
									catch (\Exception $e){
										$result = $e->getMessages();
									}

									//close connection
									curl_close($ch);

									//Insert log_jobgetrefund
									DB::connection('api_igr')->table('log_jobgetrefund')
										->insert([
											'kodeigr' => $igr_code,
											'notrans' => $idTrans,
											'url' => 'MANUAL_SPI - ' . $urlRefund,
											'param' => $param,
											'response' => $result,
											'created_at' => Carbon::now()]);
								}
							}
						}
					}
					catch (\Exception $e) {
						$kdCabangError = $igr_code;
						continue;
					}
                }
            }
            $response['status'] = 'Done Push Refund SPI';
			return $response;
        }
        else {
            $response['status'] = 'Data Refund Sudah Masuk';
            return $response;
        }
	}
	
	
	/* UPDATE REALISASI KLIK / SPI */
	public function updateRealiasi($klikCon, $con, $idTrans, $noPB, $status) {
        Try {
            $strQuery = '';
            $strQuery .= ' SELECT d.obi_prdcd prdcd, ';
            $strQuery .= '        COALESCE(d.obi_qtyrealisasi,0) qty_real, ';
            $strQuery .= '        COALESCE(ROUND(COALESCE(jd1.trjd_unitprice,jd2.trjd_unitprice,0), 2) - COALESCE(jd1.trjd_discount,jd2.trjd_discount,0)/COALESCE(jd1.trjd_quantity,jd2.trjd_quantity,1), 0) unit_price, ';
            $strQuery .= '        COALESCE(ROUND(COALESCE(jd1.trjd_baseprice,jd2.trjd_baseprice,0), 2), 0) base_price, ';
            $strQuery .= '        COALESCE(prd_flagbkp1,\'N\') || COALESCE(prd_flagbkp2,\'N\') flagpkp, ';
            $strQuery .= '        COALESCE(d.obi_qtyrealisasi,0) qty_obi, ';
            $strQuery .= '        COALESCE(d.obi_hargasatuan,0) dpp_amt, ';
            $strQuery .= '        COALESCE(d.obi_ppn,0) ppn_amt, ';
            $strQuery .= '        COALESCE(prd_frac,1) frac, ';
			$strQuery .= '        1 + (COALESCE(prd_ppn,0)/100) ppnrate, ';
			$strQuery .= '        COALESCE(sat_gram,1) / COALESCE(sat_pcs,1) konversi ';
            $strQuery .= '   FROM tbtr_obi_h h ';
            $strQuery .= '   JOIN tbtr_obi_d d ON h.obi_notrans = d.obi_notrans AND TRUNC(h.obi_tgltrans) = TRUNC(d.obi_tgltrans) ';
            $strQuery .= '   JOIN tbmaster_prodmast pr ON d.obi_prdcd = pr.prd_prdcd ';
			$strQuery .= '   LEFT JOIN konversi_item_klikigr ki ON SUBSTR(d.obi_prdcd,1,6) || \'0\' = ki.pluigr ';
            $strQuery .= '   LEFT JOIN tbtr_jualdetail jd1 ';
            $strQuery .= '     ON h.obi_nostruk = jd1.trjd_transactionno ';
            $strQuery .= '    AND TRUNC(h.obi_tglstruk) = TRUNC(jd1.trjd_transactiondate) ';
            $strQuery .= '    AND h.obi_kdmember = jd1.trjd_cus_kodemember ';
            $strQuery .= '    AND h.obi_kdstation = jd1.trjd_cashierstation ';
            $strQuery .= '    AND d.obi_prdcd = jd1.trjd_prdcd ';
            $strQuery .= '    AND h.obi_tipe = jd1.trjd_transactiontype ';
            $strQuery .= '   LEFT JOIN tbtr_jualdetail_interface jd2 ';
            $strQuery .= '     ON h.obi_nostruk = jd2.trjd_transactionno ';
            $strQuery .= '    AND TRUNC(h.obi_tglstruk) = TRUNC(jd2.trjd_transactiondate) ';
            $strQuery .= '    AND h.obi_kdmember = jd2.trjd_cus_kodemember ';
            $strQuery .= '    AND h.obi_kdstation = jd2.trjd_cashierstation ';
            $strQuery .= '    AND d.obi_prdcd = jd2.trjd_prdcd ';
            $strQuery .= '    AND h.obi_tipe = jd2.trjd_transactiontype ';
            $strQuery .= ' WHERE UPPER(h.obi_nopb) LIKE UPPER(\'%' . $noPB. '%\') ';
			if ($klikCon == 'spi') {
				$strQuery .= '   AND UPPER(h.obi_nopb) LIKE UPPER(\'%SPI%\') ';
			}
			
            $oraPB = DB::connection($con)->select( DB::raw($strQuery));
			
        } catch (\Exception $e) {
			return false;
        }
		
        if (count($oraPB) > 0) {
            try {
                DB::beginTransaction();
				
				
				foreach ($oraPB as $PBreal) {
					$plu = $PBreal->prdcd;
					$ppnrate = $PBreal->ppnrate;
					$frac = $PBreal->frac;
					
					if ($frac == 1000) {
						$realOBI = $PBreal->qty_obi;
					} else {
						$realOBI = round($PBreal->qty_obi / $frac);
					}

					if ($realOBI == 0){
						$realOBI = $PBreal->qty_obi;
					}
					$real = $PBreal->qty_real;
					if ($real > $realOBI) {
						$real = $realOBI;
					}
					
					$uprice = $PBreal->unit_price;
					$base = $PBreal->base_price;
					
					if ($uprice == 0) {
						$uprice = $PBreal->dpp_amt + $PBreal->ppn_amt;
						$uprice = $uprice * $PBreal->frac;
					}
					
					// KALAU ITEM KG
					if ($PBreal->konversi > 1) {
						$uprice = round($uprice * $PBreal->konversi / $frac,2);
						$base = round($base * $PBreal->konversi / $frac,2);
					}
					
					if ($PBreal->flagpkp == 'YY') {
						if ($real > 0 ) {
							$margin = $uprice - round($base * $ppnrate, 2);
						} else {
							$margin = 0;
						} 
						$upriceLama = $uprice;
						$uprice = round($uprice / $ppnrate, 2);
						$dpp_amt = $uprice;
						$ppn_amt = $upriceLama - $dpp_amt;
						
					} else {
						if ($real > 0 ) {
							$margin = $uprice - $base;
						} else {
							$margin = 0;
						}
						$dpp_amt = $uprice;
						$ppn_amt = 0;
					}
					
					if ($status == '9') {
						$real = 0;
						$margin = 0;
					}
					
					if ($real == 0) {
						$margin = 0;
					}
					
					if ($klikCon == 'spi') {
						// HITUNG ULANG KONVERSI
						DB::connection($klikCon)->table('transaction_details')
							->where('kode_transaksi', '=', $idTrans)
							->whereRaw("CONCAT(SUBSTR(plu,1,6),'0') = CONCAT(SUBSTR('" . $plu . "',1,6),'0')")
							->update(['qty_realisasi' => $real,
									'margin' => $margin,
									'dpp_amt' => $dpp_amt,
									'ppn_amt' => $ppn_amt,
									'updated_at' => Carbon::now()
									]);
					} else {
						DB::connection($klikCon)->table('transaction_details')
							->where('kode_transaksi', '=', $idTrans)
							->where('PLU', '=', $plu)
							->update(['qty_realisasi' => $real,
									'margin' => $margin,
									'dpp_amt' => $dpp_amt,
									'ppn_amt' => $ppn_amt,
									'updated_at' => Carbon::now()
									]);
					}                    
				}
				
				DB::connection($klikCon)->table('transaction_details')
					->where('kode_transaksi', '=', $idTrans)
					->whereNull('qty_realisasi')
					->update(['qty_realisasi' => 0,
							'margin' => 0,
							'dpp_amt' => 0,
							'ppn_amt' => 0,
							'updated_at' => Carbon::now()
							]);

                DB::commit();

                return true;
            } catch (\Exception $e){
                DB::rollback();
                return false;
            }
        }
        else {
			DB::connection($klikCon)->table('transaction_details')
				->where('kode_transaksi', '=', $idTrans)
				->whereNull('qty_realisasi')
				->update(['qty_realisasi' => 0,
						'margin' => 0,
						'dpp_amt' => 0,
						'ppn_amt' => 0,
						'updated_at' => Carbon::now()
						]);
            return true;
        }
    }
	
}
