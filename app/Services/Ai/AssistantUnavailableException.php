<?php

namespace App\Services\Ai;

use RuntimeException;

/**
 * Alasan yang aman ditampilkan ke tenant (asisten nonaktif, kuota habis).
 */
class AssistantUnavailableException extends RuntimeException {}
