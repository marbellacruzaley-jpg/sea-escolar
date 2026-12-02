<?php
/** Lógica de cobranza: calendario automático de pagos, aplicación y cancelación de pagos. */

/** Fechas de vencimiento según la periodicidad del programa. */
function fechas_pago(string $inicio, int $n, string $periodicidad): array
{
    $out = [];
    $d = new DateTime($inicio);
    if ($periodicidad === 'Quincenal') {
        // días 15 y último de cada mes, a partir de la fecha de inicio
        $c = clone $d;
        while (count($out) < $n) {
            $q15 = (clone $c)->setDate((int)$c->format('Y'), (int)$c->format('m'), 15);
            $fin = (clone $c)->modify('last day of this month');
            foreach ([$q15, $fin] as $x) if ($x >= $d && count($out) < $n) $out[] = $x->format('Y-m-d');
            $c->modify('first day of next month');
        }
    } elseif ($periodicidad === 'Mensual') {
        $dia = (int)$d->format('j');
        for ($i = 0; $i < $n; $i++) {
            $x = (new DateTime($d->format('Y-m-01')))->modify("+$i month");
            $x->setDate((int)$x->format('Y'), (int)$x->format('m'), min($dia, (int)$x->format('t')));
            $out[] = $x->format('Y-m-d');
        }
    } else {
        for ($i = 0; $i < $n; $i++) $out[] = (clone $d)->modify('+' . (7 * $i) . ' days')->format('Y-m-d');
    }
    return $out;
}

/** Crea la cuota de inscripción y los pagos periódicos del programa para una inscripción nueva. */
function generar_cuotas(int $inscripcion_id): int
{
    $i = one('SELECT i.*, g.fecha_inicio, p.inscripcion costo_insc, p.num_pagos, p.monto_pago, p.periodicidad FROM inscripciones i JOIN grupos g ON g.id=i.grupo_id JOIN programas p ON p.id=g.programa_id WHERE i.id=?', [$inscripcion_id]);
    if (!$i) return 0;
    $n = 0;
    if ((float)$i['costo_insc'] > 0) {
        q('INSERT INTO cuotas (inscripcion_id, numero, concepto, monto, vencimiento) VALUES (?,?,?,?,?)', [$inscripcion_id, 0, 'Inscripción', $i['costo_insc'], $i['fecha']]);
        $n++;
    }
    $monto = round((float)$i['monto_pago'] * (1 - (float)$i['descuento'] / 100), 2);
    if ((int)$i['num_pagos'] > 0 && $monto > 0) {
        $inicio = $i['fecha_inicio'] && $i['fecha_inicio'] > $i['fecha'] ? $i['fecha_inicio'] : $i['fecha'];
        $nombre = ['Quincenal' => 'Quincena', 'Mensual' => 'Mensualidad', 'Semanal' => 'Semana'][$i['periodicidad']] ?? 'Pago';
        foreach (fechas_pago($inicio, (int)$i['num_pagos'], $i['periodicidad']) as $k => $f) {
            q('INSERT INTO cuotas (inscripcion_id, numero, concepto, monto, vencimiento) VALUES (?,?,?,?,?)', [$inscripcion_id, $k + 1, $nombre . ' ' . ($k + 1) . ' de ' . $i['num_pagos'], $monto, $f]);
            $n++;
        }
    }
    return $n;
}

function estado_cuota(array $c): string
{
    if ($c['estado'] === 'Pendiente' || $c['estado'] === 'Parcial') return $c['vencimiento'] < hoy() ? 'Vencida' : $c['estado'];
    return $c['estado'];
}

function saldo_inscripcion(int $id): array
{
    $r = one("SELECT COALESCE(SUM(monto),0) total, COALESCE(SUM(pagado),0) pagado, COALESCE(SUM(CASE WHEN vencimiento<CURRENT_DATE THEN monto-pagado ELSE 0 END),0) vencido FROM cuotas WHERE inscripcion_id=? AND estado<>'Cancelada'", [$id]);
    $r['saldo'] = (float)$r['total'] - (float)$r['pagado'];
    return $r;
}

/** Registra un pago y lo aplica a las cuotas pendientes más antiguas. Devuelve el id del pago. */
function aplicar_pago(int $inscripcion_id, float $monto, string $fecha, string $metodo, string $ref, string $notas): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $cuotas = all("SELECT * FROM cuotas WHERE inscripcion_id=? AND estado IN ('Pendiente','Parcial') ORDER BY vencimiento, numero FOR UPDATE", [$inscripcion_id]);
        $saldo = array_sum(array_map(fn($c) => (float)$c['monto'] - (float)$c['pagado'], $cuotas));
        if ($monto <= 0) throw new RuntimeException('El monto debe ser mayor a cero.');
        if ($monto - $saldo > 0.009) throw new RuntimeException('El monto (' . money($monto) . ') es mayor al saldo pendiente (' . money($saldo) . ').');
        q('INSERT INTO pagos (inscripcion_id, fecha, monto, metodo, referencia, notas, usuario_id) VALUES (?,?,?,?,?,?,?)', [$inscripcion_id, $fecha, $monto, $metodo, $ref ?: null, $notas ?: null, usuario()['id']]);
        $pid = (int)$pdo->lastInsertId();
        q('UPDATE pagos SET folio=? WHERE id=?', ['R-' . str_pad((string)$pid, 6, '0', STR_PAD_LEFT), $pid]);
        $resto = round($monto, 2);
        foreach ($cuotas as $c) {
            if ($resto <= 0) break;
            $falta = round((float)$c['monto'] - (float)$c['pagado'], 2);
            $ap = min($falta, $resto);
            $nuevo = round((float)$c['pagado'] + $ap, 2);
            q('UPDATE cuotas SET pagado=?, estado=? WHERE id=?', [$nuevo, $nuevo + 0.009 >= (float)$c['monto'] ? 'Pagada' : 'Parcial', $c['id']]);
            q('INSERT INTO pago_detalle (pago_id, cuota_id, monto) VALUES (?,?,?)', [$pid, $c['id'], $ap]);
            $resto = round($resto - $ap, 2);
        }
        $pdo->commit();
        return $pid;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function cancelar_pago(int $pago_id): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $p = one('SELECT * FROM pagos WHERE id=? FOR UPDATE', [$pago_id]);
        if (!$p || $p['cancelado']) throw new RuntimeException('El pago no existe o ya estaba cancelado.');
        foreach (all('SELECT d.*, c.monto cmonto, c.pagado FROM pago_detalle d JOIN cuotas c ON c.id=d.cuota_id WHERE d.pago_id=?', [$pago_id]) as $d) {
            $nuevo = max(0, round((float)$d['pagado'] - (float)$d['monto'], 2));
            q('UPDATE cuotas SET pagado=?, estado=? WHERE id=?', [$nuevo, $nuevo <= 0 ? 'Pendiente' : 'Parcial', $d['cuota_id']]);
        }
        q('UPDATE pagos SET cancelado=1 WHERE id=?', [$pago_id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
