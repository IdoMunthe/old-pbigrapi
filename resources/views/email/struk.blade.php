<body style="width: 600px; border:1px solid #CCC; border-radius: 1%; margin: 0 auto;">
<table class="table table-striped table-condensed table-responsive" style="color: #333;
              font-size: 13px;
              font-weight: 700;
              font-family: 'Lato,sans-serif;';
              padding: 10px;" width="100%">
    <tbody>
    <tr class="warning">
        <td style="text-align: center;">
            <img src="{{ env('URL').'logo.png' }}" style="padding-bottom: 10px;font-style: italic;color: #999;"  alt="LogoKlikIndogrosir">
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left; padding-left: 20px;">
            <span> Dear, Bpk/Ibu {{ $namaPemesan }}</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center; font-size: 18px;">
            <span> Pesanan No. #<span style="color: #005FAF;">{{ $noPB }}</span> Dalam Proses Pengiriman.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;font-size: 14px; ">
            <span>Pesanan dikirim dari Indogrosir {{ $namaCabang }} tgl {{ $tanggalPengiriman }},</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;font-size: 14px; ">
            <span> Dengan nomor surat jalan / resi : <span style="color: #005FAF;">{{ $nomorSJ }}</span>.</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center; padding-top: 5px;" colspan="2">
            Untuk melihat riwayat pemesanan Anda, silahkan kunjungi
            <a href="https://www.klikindogrosir.com/public/">
                <button style="padding: 2px 10px;
                            color: white;
                            background: Steelblue;
                            border-radius: 5%;
                            border: 1px solid steelblue;
                            margin-left: 5px;
                            cursor: pointer;">
                    History Pesanan
                </button>
            </a>
        </td>
    </tr>

    <tr class="warning">
        <td colspan="2">
            <hr style="margin: 5px 5px 0px 5px;">
            <table class="table table-striped table-condensed table-responsive" style="color: #555;
                            font-size: 13px;
                            font-weight: 700;
                            padding: 5px;
                            font-family: 'Lato,sans-serif;';">
                <tbody>
                <tr class="warning">
                    <td style="text-align: left;width: 5%; padding-right: 20px;padding-left: 20px;" rowspan="3">
                        <img src="{{ env('URL').'infoNew.png' }}" style="width: 50px; font-style: italic;color: #999;" alt="info">
                    </td>
                    <td style="text-align: left;">Jika Anda Memerlukan Bantuan atau Informasi Lebih Lanjut,</td>
                </tr>

                <tr class="warning">
                    <td style="text-align: left;">Silahkan Hubungi Customer Service KlikIndogrosir di (021) 6983 0063</td>
                </tr>

                <tr>
                    <td style="text-align: left;">Pada Hari Senin - Jumat, Pukul 08.00 - 17.00</td>
                </tr>
                </tbody>
            </table>
            <hr style="margin: 0px 5px 5px 5px;">
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: center;font-size: 12px;font-style: italic;">
            *Email ini dibuat secara otomatis, mohon tidak mengirimkan balasan ke Email ini
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; padding-top: 10px;" colspan="2">
            <span>Hormat Kami,</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; font-size: 14px;" colspan="2">
            <span>Tim KlikIndogrosir</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 12px; " colspan="2">
            <img src="{{ env('URL').'logo.png' }}" style="font-style: italic;color: #999;width: 150px;" alt="LogoKlikIndogrosir">
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; " colspan="2">
            <span>Head Office Indogrosir Ancol</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; " colspan="2">
            <span>Jl. Ancol Barat no 9-10, Ancol, Pademangan, Jakarta Utara 14430</span>
        </td>
    </tr>

    <tr class="warning">
        <td style="text-align: left;padding-left: 20px; " colspan="2">
            Telp : (021) 6983 0063
        </td>
    </tr>
    </tbody>
</table>
</body>