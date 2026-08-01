<?php
declare(strict_types=1);
interface PacAdapter {public function timbrar(array $comprobante):array;public function cancelar(string $uuid,string $motivo,?string $sustitucion=null):array;public function consultar(string $uuid):array;}
final class PacNoConfigurado implements PacAdapter {private function fail():never{throw new RuntimeException('Selecciona un PAC y configura su adaptador antes de timbrar.');}public function timbrar(array $comprobante):array{$this->fail();}public function cancelar(string $uuid,string $motivo,?string $sustitucion=null):array{$this->fail();}public function consultar(string $uuid):array{$this->fail();}}
