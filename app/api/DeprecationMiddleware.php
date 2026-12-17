<?php

/** Signale aux clients que la version appelée est obsolète. */
final class DeprecationMiddleware
{
    public function __construct(
        private string $depuis,
        private string $retrait,
        private string $successeur
    ) {
    }

    public function before(): void
    {
        $reponse = Flight::response();
        $reponse->header('Deprecation', '@' . strtotime($this->depuis . ' UTC'));
        $reponse->header('Sunset', gmdate('D, d M Y H:i:s', strtotime($this->retrait . ' UTC')) . ' GMT');
        $reponse->header('Link', '<' . $this->successeur . '>; rel="successor-version"');
    }
}