<?php

namespace App\Services\Courses;

use RuntimeException;

/** A course bundle (.zip) that cannot be read or is not safe to open. The message is meant for the person who uploaded it. */
class BundleException extends RuntimeException {}
