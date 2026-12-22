<?php

namespace App\Exceptions;

use RuntimeException;

/** A business rule stopped the action. The message is written for the person using the app. */
class RuleBroken extends RuntimeException {}
