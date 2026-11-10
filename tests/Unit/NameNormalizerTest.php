<?php

namespace Tests\Unit;

use App\Services\NameNormalizer;
use PHPUnit\Framework\TestCase;

class NameNormalizerTest extends TestCase
{
    /**
     * Teste la suppression des accents et mise en minuscules.
     */
    public function test_normalizes_accents_and_case(): void
    {
        $this->assertEquals('mukendi', NameNormalizer::normalize('MUKÉNDI'));
        $this->assertEquals('eleve', NameNormalizer::normalize('Élève'));
        $this->assertEquals('francois', NameNormalizer::normalize('François'));
    }

    /**
     * Teste la réduction des espaces superflus.
     */
    public function test_normalizes_whitespace(): void
    {
        $this->assertEquals('jean paul', NameNormalizer::normalize("   Jean \t  Paul   \n "));
    }

    /**
     * Teste la génération de la clé complète.
     */
    public function test_generates_name_key_correctly(): void
    {
        $key1 = NameNormalizer::generateKey('KABANGA', 'TSHIMANGA', 'Jean-Luc');
        $key2 = NameNormalizer::generateKey('  kabanga ', '  tshimanga', 'jean-luc');

        $this->assertEquals('kabanga tshimanga jean-luc', $key1);
        $this->assertEquals($key1, $key2);
    }

    /**
     * Teste la génération avec postnom nul ou vide.
     */
    public function test_generates_name_key_without_middle_name(): void
    {
        $key = NameNormalizer::generateKey('MBUYI', null, 'Sarah');
        $this->assertEquals('mbuyi sarah', $key);

        $keyWithEmpty = NameNormalizer::generateKey('MBUYI', '', 'Sarah');
        $this->assertEquals('mbuyi sarah', $keyWithEmpty);
    }
}
