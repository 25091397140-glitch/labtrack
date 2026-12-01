<?php

// Interface = "kontrak": class yang implement WAJIB punya method-method ini
interface Authenticatable
{
    public function getId(): int;
    public function getRole(): string;
    public function getDashboardUrl(): string;
    public function getMenu(): array;
}