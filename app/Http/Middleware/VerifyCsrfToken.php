<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as BaseVerifier;

class VerifyCsrfToken extends BaseVerifier
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        'upload',
		'uploadv2',
        'upload_KonvAtas',
        'update',
        'uploadTMI',
        'getAlamat',
		'getAlamatSPI',
        'terimaPesanan',
        'api/getpoinfo',
        'get-member-OMI',
		'realKLIK',
		'realSPI',
		'refundKLIK',
		'refundSPI',
		'upload-pg',
		'push-refund',
		'get-pb',
		'inquiry-member',
		'inquiry-member-by-code',
    ];
}
