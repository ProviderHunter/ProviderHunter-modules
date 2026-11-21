<?php

namespace ProviderHunter;

/**
 * Thrown on any API or network error.
 * getCode() holds the HTTP status (0 for network/transport errors).
 */
class ProviderHunterException extends \RuntimeException
{
}
