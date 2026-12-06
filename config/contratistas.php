<?php

/*
 * Cumplimiento de contratistas (subcontratación de obra).
 *
 * periodicidad:
 *   unico         se entrega una vez (acta, SIROC por obra)
 *   vigencia      vale hasta fecha_vencimiento; si no se captura, fecha_emision + dias
 *   mensual       un documento por mes (periodo AAAA-MM); se exige el último mes cuyo pago ya venció (día 17)
 *   cuatrimestral un documento por cuatrimestre (AAAA-C1..C3); se exige el último cuya fecha límite pasó
 * ambito: contratista | contrato (uno por cada subcontrato vigente o terminado)
 * aplica: todos | moral | repse (solo si el contratista presta servicios u obras especializadas)
 * resultado: la opinión debe venir "positiva" para contar
 * bloquea: sin este requisito al corriente no se paga al contratista
 */
return [
    // Apagar el bloqueo deja el semáforo como aviso sin detener pagos
    'bloquear_pagos' => env('CONTRATISTAS_BLOQUEAR_PAGOS', true),
    'dias_aviso' => 15,

    'requisitos' => [
        'repse' => ['nombre' => 'Registro REPSE (STPS)', 'periodicidad' => 'vigencia', 'dias' => 1095, 'ambito' => 'contratista', 'aplica' => 'repse',
            'folio' => 'Número de registro', 'bloquea' => true, 'ayuda' => 'Aviso de registro de prestadoras de servicios u obras especializadas; se renueva cada 3 años.'],
        'opinion_sat' => ['nombre' => 'Opinión de cumplimiento SAT (32-D)', 'periodicidad' => 'vigencia', 'dias' => 30, 'ambito' => 'contratista', 'aplica' => 'todos',
            'resultado' => true, 'folio' => 'Folio', 'bloquea' => true, 'ayuda' => 'Debe ser positiva; vale 30 días naturales desde su emisión.'],
        'opinion_imss' => ['nombre' => 'Opinión de cumplimiento IMSS', 'periodicidad' => 'vigencia', 'dias' => 30, 'ambito' => 'contratista', 'aplica' => 'todos',
            'resultado' => true, 'folio' => 'Folio', 'bloquea' => true, 'ayuda' => 'Opinión de obligaciones en materia de seguridad social; vale 30 días.'],
        'opinion_infonavit' => ['nombre' => 'Constancia de situación Infonavit', 'periodicidad' => 'vigencia', 'dias' => 30, 'ambito' => 'contratista', 'aplica' => 'todos',
            'resultado' => true, 'folio' => 'Folio', 'bloquea' => true, 'ayuda' => 'Sin adeudos; vale 30 días.'],
        'cuotas_imss' => ['nombre' => 'Pago de cuotas IMSS (SUA / SIPARE)', 'periodicidad' => 'mensual', 'ambito' => 'contratista', 'aplica' => 'todos',
            'bloquea' => true, 'ayuda' => 'Comprobante de pago de cuotas obrero-patronales del mes (vence el día 17 del mes siguiente).'],
        'icsoe' => ['nombre' => 'Informativa ICSOE (IMSS)', 'periodicidad' => 'cuatrimestral', 'ambito' => 'contratista', 'aplica' => 'repse',
            'bloquea' => true, 'ayuda' => 'Informativa de contratos de servicios u obras especializadas; se presenta en enero, mayo y septiembre.'],
        'sisub' => ['nombre' => 'Informativa SISUB (Infonavit)', 'periodicidad' => 'cuatrimestral', 'ambito' => 'contratista', 'aplica' => 'repse',
            'bloquea' => true, 'ayuda' => 'Sistema de subcontratación del Infonavit; mismas fechas que ICSOE.'],
        'siroc' => ['nombre' => 'Registro de obra SIROC (IMSS)', 'periodicidad' => 'unico', 'ambito' => 'contrato', 'aplica' => 'todos',
            'folio' => 'Número de registro de obra', 'bloquea' => true, 'ayuda' => 'Registro de la obra ante el IMSS por cada contrato.'],
        'csf' => ['nombre' => 'Constancia de situación fiscal', 'periodicidad' => 'vigencia', 'dias' => 90, 'ambito' => 'contratista', 'aplica' => 'todos',
            'bloquea' => false, 'ayuda' => 'Para validar RFC, régimen y domicilio fiscal; se pide actualizada cada 3 meses.'],
        'acta_constitutiva' => ['nombre' => 'Acta constitutiva y poder', 'periodicidad' => 'unico', 'ambito' => 'contratista', 'aplica' => 'moral',
            'bloquea' => false, 'ayuda' => 'Solo personas morales.'],
        'poliza_rc' => ['nombre' => 'Póliza de responsabilidad civil', 'periodicidad' => 'vigencia', 'dias' => 365, 'ambito' => 'contratista', 'aplica' => 'todos',
            'folio' => 'Número de póliza', 'bloquea' => false, 'ayuda' => 'Daños a terceros en obra.'],
    ],
];
