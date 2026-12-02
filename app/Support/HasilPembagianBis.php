<?php

namespace App\Support;

final class HasilPembagianBis
{
    /**
     * @param  array<int|string, int|string>  $penempatan  id pendaftaran => id bis, dalam urutan penempatan
     * @param  list<int|string>  $tidakMuat  id pendaftaran yang tidak muat di bis mana pun
     */
    public function __construct(
        public readonly array $penempatan,
        public readonly array $tidakMuat,
    ) {}
}
