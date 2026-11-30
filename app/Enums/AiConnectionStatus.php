<?php

namespace App\Enums;

enum AiConnectionStatus: string
{
    case Connected = 'connected';
    case AuthenticationFailed = 'authentication_failed';
    case InvalidApiKey = 'invalid_api_key';
    case InvalidBaseUrl = 'invalid_base_url';
    case Timeout = 'timeout';
    case ProviderUnreachable = 'provider_unreachable';
    case Error = 'error';
}
