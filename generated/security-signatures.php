<?php
// ÜRETİLMİŞ DOSYA — ELLE DÜZENLEME.
// Kaynak: src/lib/monitor/security/imzalar.ts
// Üretici: wp-plugin/generate.mts (npm run wp:gen)
defined( 'ABSPATH' ) || exit;

return array(
  'page' => array(
    array(
      'key' => 'kumar.gacor',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bgacor\\b~iu',
    ),
    array(
      'key' => 'kumar.togel',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\btogel\\b~iu',
    ),
    array(
      'key' => 'kumar.maxwin',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bmaxwin\\b~iu',
    ),
    array(
      'key' => 'kumar.situs',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bsitus\\s+(?:slot|judi|togel)\\b~iu',
    ),
    array(
      'key' => 'kumar.slotBaglam',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bslot\\s+(?:online|gacor|resmi|terpercaya|deposit)\\b~iu',
    ),
    array(
      'key' => 'kumar.depositPulsa',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bdeposit\\s+pulsa\\b~iu',
    ),
    array(
      'key' => 'kumar.judi',
      'family' => 'kumar',
      'power' => 1,
      'rx' => '~\\bjudi\\b~iu',
    ),
    array(
      'key' => 'kumar.rtp',
      'family' => 'kumar',
      'power' => 1,
      'rx' => '~\\brtp\\s+(?:live|slot)\\b~iu',
    ),
    array(
      'key' => 'kumar.denemeBonusu',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bdeneme\\s+bonusu\\b~iu',
    ),
    array(
      'key' => 'kumar.bahisSiteleri',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bbahis\\s+siteleri\\b~iu',
    ),
    array(
      'key' => 'kumar.canli',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bcanl[ıi]\\s+(?:casino|bahis|rulet)\\b~iu',
    ),
    array(
      'key' => 'kumar.casinoSiteleri',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bcasino\\s+siteleri\\b~iu',
    ),
    array(
      'key' => 'kumar.guvenilir',
      'family' => 'kumar',
      'power' => 2,
      'rx' => '~\\bg[üu]venilir\\s+(?:bahis|casino)\\b~iu',
    ),
    array(
      'key' => 'kumar.casino',
      'family' => 'kumar',
      'power' => 1,
      'rx' => '~\\bcasino\\b~iu',
    ),
    array(
      'key' => 'kumar.slot',
      'family' => 'kumar',
      'power' => 1,
      'rx' => '~\\bslot\\b~iu',
    ),
    array(
      'key' => 'eczane.satis',
      'family' => 'eczane',
      'power' => 2,
      'rx' => '~\\b(?:buy|order|cheap|generic)\\s+(?:viagra|cialis|levitra|tramadol|kamagra|priligy)\\b~iu',
    ),
    array(
      'key' => 'eczane.recetesiz',
      'family' => 'eczane',
      'power' => 2,
      'rx' => '~\\bwithout\\s+(?:a\\s+)?prescription\\b~iu',
    ),
    array(
      'key' => 'eczane.ilac',
      'family' => 'eczane',
      'power' => 1,
      'rx' => '~\\b(?:viagra|cialis|levitra|kamagra|tramadol)\\b~iu',
    ),
    array(
      'key' => 'replika.tr',
      'family' => 'replika',
      'power' => 2,
      'rx' => '~\\breplika\\s+(?:saat|[çc]anta|ayakkab[ıi]|parf[üu]m)\\b~iu',
    ),
    array(
      'key' => 'replika.en',
      'family' => 'replika',
      'power' => 2,
      'rx' => '~\\breplica\\s+(?:watch(?:es)?|handbags?|bags?|shoes)\\b~iu',
    ),
    array(
      'key' => 'replika.outlet',
      'family' => 'replika',
      'power' => 2,
      'rx' => '~\\b(?:louis\\s+vuitton|gucci|rolex|ray[-\\s]?ban|michael\\s+kors)\\s+outlet\\b~iu',
    ),
    array(
      'key' => 'replika.jersey',
      'family' => 'replika',
      'power' => 2,
      'rx' => '~\\bcheap\\s+(?:nfl\\s+|soccer\\s+)?jerseys\\b~iu',
    ),
    array(
      'key' => 'yetiskin.eskort',
      'family' => 'yetiskin',
      'power' => 2,
      'rx' => '~(?<!ford\\s)\\bes[ck]ort(?:lar[ıi]?|s|u)?\\b~iu',
    ),
    array(
      'key' => 'yetiskin.porno',
      'family' => 'yetiskin',
      'power' => 2,
      'rx' => '~\\bporn(?:o|ografi)?\\b~iu',
    ),
  ),
  'html' => array(
    array(
      'key' => 'tuzak.packer',
      'family' => 'tuzak',
      'power' => 1,
      'rx' => '~eval\\(function\\(p,a,c,k,e~u',
    ),
    array(
      'key' => 'tuzak.charCode',
      'family' => 'tuzak',
      'power' => 1,
      'rx' => '~String\\.fromCharCode\\((?:\\s*\\d+\\s*,){24,}~u',
    ),
    array(
      'key' => 'tuzak.kodluYaz',
      'family' => 'tuzak',
      'power' => 2,
      'rx' => '~document\\.write\\(\\s*(?:unescape|atob)\\s*\\(~iu',
    ),
  ),
  'domain' => array(
    array(
      'key' => 'kumar.domain',
      'family' => 'kumar',
      'rx' => '~gacor|togel|maxwin|judi|casino~iu',
    ),
    array(
      'key' => 'eczane.domain',
      'family' => 'eczane',
      'rx' => '~viagra|cialis|kamagra~iu',
    ),
    array(
      'key' => 'yetiskin.domain',
      'family' => 'yetiskin',
      'rx' => '~escort|eskort|porno?~iu',
    ),
  ),
);
