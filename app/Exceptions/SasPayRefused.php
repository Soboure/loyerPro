<?php

namespace App\Exceptions;

use Illuminate\Http\Client\HttpClientException;

/** SasPay a refusé la demande. Le message contient sa raison, jamais la clé. */
class SasPayRefused extends HttpClientException {}
