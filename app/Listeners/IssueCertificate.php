<?php

namespace App\Listeners;

use App\Events\LearningActivityCompleted;
use App\Services\CertificateService;

class IssueCertificate
{
    public function __construct(private readonly CertificateService $certificates) {}

    public function handle(LearningActivityCompleted $event): void
    {
        $this->certificates->issueFor($event->record);
    }
}
