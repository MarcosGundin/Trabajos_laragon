<?php 
    declare(strict_types=1);

    /** Escapa texto para imprimirlo seguro en HTML (evita XSS). */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
  
    // Genera un token CSRF para la sesion actual
    function generateCsrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    // Devuelve el campo oculto con el token CSRF para incluirlo en los formularios.
    function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
    }

    // Comprueba si el token recibido coincide con el guardado en la sesion.
    function verifyCsrfToken(?string $token): bool
    {
        if (
            !isset($_SESSION['csrf_token']) ||
            !is_string($_SESSION['csrf_token']) ||
            $token === null
        ) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // Sirve para saber si un enlace del menu es el de la pagina actual. Compara el archivo del
    // enlace con el archivo en el que estamos y, si coinciden, devuelve el atributo
    // class="activo" para que el CSS lo pinte distinto. Si no coinciden devuelve un texto vacio.
    function esActiva($pagina, $actual) {
    return $pagina === $actual ? ' class="activo"' : '';
    }
    // Recibe el array de deportes y una categoria y devuelve un array nuevo solo con los
    // deportes de esa categoria. Recorre todos con un foreach y va guardando en $result los
    // que coinciden. Se usa en el index para separar individuales y de equipo.
    function getSportsByCategory(array $sports, string $category): array
    {
        $result = [];

        foreach ($sports as $sport) {
            if ($sport['category'] == $category) {
                $result[] = $sport;
            }
        }

        return $result;
    }
    // Devuelve un span con el mensaje de error de un campo concreto, ya escapado con e().
    // Si ese campo no tiene error en el array $errors devuelve un texto vacio, asi se puede
    // llamar siempre debajo de cada input sin comprobar nada antes.
    function fieldError(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<span class="field-error" role="alert">' . e($errors[$field]) . '</span>'
        : '';
}
    // Coge un campo de $_POST como texto. Si no existe, o llega como array porque
    // alguien ha toqueteado el formulario, devuelve una cadena vacia. Quita los
    // espacios de los lados con trim.
    function obtenerTexto(string $campo): string
    {
        $dato = $_POST[$campo] ?? '';
        return is_string($dato) ? trim($dato) : '';
    }
    // Si no hay usuario en la sesion redirige al login. El exit es para que la
    // pagina no siga ejecutandose despues de mandar la redireccion.
    function requireLogin(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: login.php');
            exit;
        }
    }
    // Crea una cookie. Para borrarla se le pasa una caducidad que ya haya pasado.
    // path / hace que valga en toda la web, httponly impide que JavaScript la lea y
    // samesite evita que se mande en peticiones POST que vengan de otras webs.
    function establecerCookie(string $nombre, string $valor, int $caduca): void
    {
        setcookie($nombre, $valor, [
            'expires' => $caduca,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    function cookieOpcion(string $nombre, array $opciones, string $porDefecto): string
    {
        $guardado = $_COOKIE[$nombre] ?? '';
        if (is_string($guardado) && array_key_exists($guardado, $opciones)) {
            return $guardado;
        }
        return $porDefecto;
    }

    // Tema que hay que aplicar (claro por defecto)
    function temaActual(): string
    {
        return cookieOpcion('tema', OPCIONES_TEMA, 'light');
    }
    // Suma una visita a la cookie visits. Tambien actualizo $_COOKIE a mano para que
    // el footer de esta misma peticion ya enseñe el numero nuevo.
    function sumarVisita(): void
    {
        $previas = $_COOKIE['visits'] ?? '0';
        $total = (is_string($previas) ? max(0, (int) $previas) : 0) + 1;

        establecerCookie('visits', (string) $total, time() + VIDA_COOKIE);
        $_COOKIE['visits'] = (string) $total;
    }

    // Comprueba los datos de un entrenamiento y devuelve una lista con los mensajes
    // de error. Si la lista viene vacia es que esta todo correcto.
    function validateTraining(array $input): array
    {
        $fallos = [];

        // Fecha: obligatoria, real y que no sea de un dia futuro.
        // Los textos Y-m-d se pueden comparar con > porque se ordenan como fechas.
        $dia = $input['date'];
        if ($dia === '') {
            $fallos[] = 'La fecha es obligatoria.';
        } else {
            $objetoFecha = DateTimeImmutable::createFromFormat('!Y-m-d', $dia);
            if ($objetoFecha === false || $objetoFecha->format('Y-m-d') !== $dia) {
                $fallos[] = 'La fecha no es válida.';
            } elseif ($dia > date('Y-m-d')) {
                $fallos[] = 'La fecha no puede ser futura.';
            }
        }

        // Tipo: tiene que ser una de las claves de TIPOS_SESION
        if (!array_key_exists($input['type'], TIPOS_SESION)) {
            $fallos[] = 'Elige un tipo de sesión válido.';
        }

        // Duracion: entero entre 5 y 360
        $minutos = filter_var($input['duration'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => MINUTOS_MIN, 'max_range' => MINUTOS_MAX],
        ]);
        if ($minutos === false) {
            $fallos[] = 'La duración debe ser un entero entre ' . MINUTOS_MIN . ' y ' . MINUTOS_MAX . ' minutos.';
        }

        // RPE: entero entre 1 y 10
        $esfuerzo = filter_var($input['rpe'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => ESFUERZO_MIN, 'max_range' => ESFUERZO_MAX],
        ]);
        if ($esfuerzo === false) {
            $fallos[] = 'El esfuerzo percibido (RPE) debe ser un entero entre ' . ESFUERZO_MIN . ' y ' . ESFUERZO_MAX . '.';
        }

        // Sensaciones: opcionales, con un maximo de 200 caracteres
        if (mb_strlen($input['notes']) > LIMITE_SENSACIONES) {
            $fallos[] = 'Las sensaciones no pueden pasar de ' . LIMITE_SENSACIONES . ' caracteres.';
        }

        // Lesion: si marca la casilla tiene que explicar que le pasa
        if ($input['injury_checked'] && $input['injury'] === '') {
            $fallos[] = 'Has marcado lesión o molestia, tienes que describirla.';
        }

        return $fallos;
    }

    // Carga de la sesion: minutos multiplicados por el esfuerzo percibido
    function calculateLoad(int $duration, int $rpe): int
    {
        return $duration * $rpe;
    }
    // Calcula las estadisticas a partir del array de entrenamientos y las devuelve
    // juntas en un array: total de sesiones, minutos, RPE medio y carga total.
    function resumenEntrenamientos(array $sesiones): array
    {
        $cuantas = count($sesiones);
        $minutosSumados = array_sum(array_column($sesiones, 'duration'));

        $cargaSumada = 0;
        foreach ($sesiones as $s) {
            $cargaSumada += calculateLoad($s['duration'], $s['rpe']);
        }

        // Si todavia no hay sesiones no se puede dividir, y la media es 0
        $media = $cuantas > 0
            ? array_sum(array_column($sesiones, 'rpe')) / $cuantas
            : 0;

        return [
            'total' => $cuantas,
            'minutos' => $minutosSumados,
            'esfuerzo_medio' => round($media, 1),
            'carga' => $cargaSumada,
        ];
    }

        // ---- PASO 7: csv ----
    // readTrainings y escribir_csv las cogi de data/ejemploinicial.php y las adapte.

    // Si el fichero no existe lo creo con la cabecera
    function crearFicheroSiNoExiste(string $file): void
    {
        if (!file_exists($file)) {
            $h = @fopen($file, 'w'); // la @ es para que no salga el warning de PHP
            if ($h !== false) {
                fputcsv($h, ['username', 'date', 'type', 'duration', 'rpe', 'notes', 'injury']);
                fclose($h);
            }
        }
    }

    // Lee el csv y devuelve solo las filas del usuario, cada una como array asociativo
    function readTrainings(string $file, string $username): array
    {
        $result = [];

        crearFicheroSiNoExiste($file);
        $h = @fopen($file, 'r');

        if ($h === false) {
            // en vez de echo y exit lanzo una excepcion y la pagina enseña el mensaje
            throw new Exception('No se ha podido abrir el fichero de entrenamientos.');
        }

        flock($h, LOCK_SH);

        $cabeceras = fgetcsv($h); // la primera linea es la cabecera, asi que la salto
        while (($fila = fgetcsv($h)) !== false) {
            // si la fila esta rota o en blanco la salto, si no array_combine da error
            if (count($fila) !== count($cabeceras)) {
                continue;
            }

            $training = array_combine($cabeceras, $fila);

            if ($training['username'] === $username) {
                // del csv todo llega como texto, lo paso a int para calculateLoad
                $training['duration'] = (int) $training['duration'];
                $training['rpe'] = (int) $training['rpe'];
                $result[] = $training;
            }
        }

        flock($h, LOCK_UN);
        fclose($h);

        return $result;
    }

    // Añade una fila al final del csv. Devuelve false si no se ha podido escribir
    function escribir_csv(string $file, array $registro): bool
    {
        crearFicheroSiNoExiste($file);
        $h = @fopen($file, 'a');

        if ($h === false) {
            return false;
        }

        flock($h, LOCK_EX); // cojo la llave
        fputcsv($h, $registro);
        flock($h, LOCK_UN); // devuelvo la llave

        fclose($h);

        return true;
    }

    //FUNCION PARA CALCULAR PRECIO DE LA COMPETICION
    function calculatePrice(float $base, int $discount, array $extraPrices): float {
    $precioFinal = $base - ($base * $discount / 100);

    foreach ($extraPrices as $precioExtra) {
        $precioFinal += $precioExtra;
    }

    return $precioFinal;
    }

    // ===============================================================
    // EJERCICIO 2: RECORDS PERSONALES
    // ===============================================================

    // Comparador para usort. Antes (en history.php) usaba una funcion anonima, pero la hoja
    // las penaliza, asi que ahora es una funcion normal con nombre y se pasa como texto.
    // Esta ordena por fecha, de la mas nueva a la mas vieja.
    function compararPorFechaDesc(array $a, array $b): int
    {
        return $b['date'] <=> $a['date'];
    }

    // Igual que la de arriba pero ordena por carga maxima de mayor a menor.
    // <=> devuelve -1, 0 o 1; si pongo $b delante de $a el orden sale descendente.
    function compararPorCargaMaxima(array $a, array $b): int
    {
        return $b['max_load'] <=> $a['max_load'];
    }

    // Recibe las sesiones del usuario (las que devuelve readTrainings) y devuelve UNA FILA
    // POR TIPO con: sesiones, duracion maxima, carga maxima (duracion x RPE) y RPE medio.
    // Es la misma idea del array acumulador que usaba en history.php para $porTipo,
    // pero con mas datos.
    function recordsByType(array $trainings): array
    {
        // PASO 1: recorro las sesiones y voy acumulando por tipo.
        // La clave del array es el tipo, asi que cada sesion suma en "su" cajon.
        $acumulado = [];
        foreach ($trainings as $s) {
            $tipo = $s['type'];

            // La primera vez que veo un tipo creo su cajon con todo a cero
            if (!isset($acumulado[$tipo])) {
                $acumulado[$tipo] = [
                    'type' => $tipo,
                    'sessions' => 0,
                    'max_duration' => 0,
                    'max_load' => 0,
                    'rpe_sum' => 0, // guardo la SUMA de RPE; la media se calcula al final
                ];
            }

            // Reutilizo calculateLoad() de clase (duracion x RPE)
            $carga = calculateLoad($s['duration'], $s['rpe']);

            $acumulado[$tipo]['sessions']++;
            $acumulado[$tipo]['rpe_sum'] += $s['rpe'];
            // max() se queda con el mayor de los dos: el que ya tenia o el nuevo
            $acumulado[$tipo]['max_duration'] = max($acumulado[$tipo]['max_duration'], $s['duration']);
            $acumulado[$tipo]['max_load'] = max($acumulado[$tipo]['max_load'], $carga);
        }

        // PASO 2: calculo el RPE medio (suma / sesiones) con un decimal y paso a una lista
        // normal ($filas[] = ...) para poder ordenarla con usort, que no vale con claves de texto.
        // Aqui sessions nunca es 0 porque el cajon solo existe si hubo alguna sesion.
        $filas = [];
        foreach ($acumulado as $fila) {
            $filas[] = [
                'type' => $fila['type'],
                'sessions' => $fila['sessions'],
                'max_duration' => $fila['max_duration'],
                'max_load' => $fila['max_load'],
                'avg_rpe' => round($fila['rpe_sum'] / $fila['sessions'], 1),
            ];
        }

        // PASO 3: ordeno por carga maxima, de mayor a menor
        usort($filas, 'compararPorCargaMaxima');

        return $filas;
    }

    // Porcentaje de sesiones con lesion o molestia (injury no vacio), con un decimal.
    function injuryPercentage(array $trainings): float
    {
        $total = count($trainings);

        // Si no hay sesiones no se puede dividir entre cero, asi que devuelvo 0 (como hago
        // en resumenEntrenamientos con la media)
        if ($total === 0) {
            return 0.0;
        }

        $conLesion = 0;
        foreach ($trainings as $s) {
            if ($s['injury'] !== '') {
                $conLesion++;
            }
        }

        return round($conLesion / $total * 100, 1);
    }

    // Se queda solo con las sesiones de un tipo. Si $tipo viene vacio devuelve todas.
    // Es el mismo foreach con if que hago en history.php para el filtro, pero metido
    // en una funcion para usarlo tambien aqui.
    function filterByType(array $trainings, string $tipo): array
    {
        if ($tipo === '') {
            return $trainings;
        }

        $result = [];
        foreach ($trainings as $s) {
            if ($s['type'] === $tipo) {
                $result[] = $s;
            }
        }
        return $result;
    }

    // ===============================================================
    // EJERCICIO 3: RETOS PERSONALES (data/challenges.csv)
    // Estan hechas con las mismas ideas que crearFicheroSiNoExiste, readTrainings y
    // escribir_csv (leer/escribir csv con flock) y que delete.php (reescribir el csv).
    // ===============================================================

    // Si el fichero no existe lo creo con su cabecera (igual que crearFicheroSiNoExiste)
    function crearFicheroRetosSiNoExiste(string $file): void
    {
        if (!file_exists($file)) {
            $h = @fopen($file, 'w');
            if ($h !== false) {
                flock($h, LOCK_EX);
                fputcsv($h, CABECERA_RETOS);
                flock($h, LOCK_UN);
                fclose($h);
            }
        }
    }

    // Lee TODAS las filas del csv (de todos los usuarios) como arrays asociativos.
    // Es readTrainings pero sin el filtro por usuario. El filtro lo hace la funcion de abajo.
    function readAllChallenges(string $file): array
    {
        crearFicheroRetosSiNoExiste($file);
        $h = @fopen($file, 'r');

        if ($h === false) {
            throw new Exception('No se ha podido abrir el fichero de retos.');
        }

        flock($h, LOCK_SH); // llave de lectura: varios pueden leer a la vez

        $result = [];
        $cabeceras = fgetcsv($h); // la primera linea es la cabecera
        while ($cabeceras !== false && ($fila = fgetcsv($h)) !== false) {
            // fila rota o en blanco: la salto, si no array_combine da error
            if (count($fila) !== count($cabeceras)) {
                continue;
            }
            $result[] = array_combine($cabeceras, $fila);
        }

        flock($h, LOCK_UN);
        fclose($h);

        return $result;
    }

    // Devuelve solo los retos del usuario que me pasan (el de la sesion)
    function readChallenges(string $file, string $username): array
    {
        $result = [];
        foreach (readAllChallenges($file) as $reto) {
            if ($reto['username'] === $username) {
                $result[] = $reto;
            }
        }
        return $result;
    }

    // ALTA: añade una fila al final del csv (como escribir_csv). Modo 'a' = añadir al final.
    function addChallenge(string $file, array $reto): bool
    {
        crearFicheroRetosSiNoExiste($file);
        $h = @fopen($file, 'a');

        if ($h === false) {
            return false;
        }

        flock($h, LOCK_EX); // llave de escritura: nadie mas escribe mientras la tengo
        fputcsv($h, [$reto['id'], $reto['username'], $reto['title'], $reto['target'], $reto['status']]);
        fflush($h);
        flock($h, LOCK_UN);
        fclose($h);

        return true;
    }

    // COMPLETAR o ELIMINAR un reto reescribiendo el csv entero (como hace delete.php).
    // $accion es 'complete' o 'delete'.
    // LA COMPROBACION DEL PROPIETARIO ESTA AQUI: solo toco la fila si coincide el id Y el
    // usuario de la sesion. Si el id existe pero es de otro, la fila no se toca.
    // Devuelve true si ha cambiado algo y false si no (no existe, no es tuyo, ya estaba hecho...).
    function changeChallenge(string $file, string $id, string $username, string $accion): bool
    {
        crearFicheroRetosSiNoExiste($file);

        // 'c+' = leer y escribir sin borrar el contenido al abrir (igual que en delete.php)
        $h = @fopen($file, 'c+');
        if ($h === false) {
            return false;
        }

        // Cojo la llave ANTES de leer y no la suelto hasta haber escrito. Asi nadie
        // cambia el fichero entre mi lectura y mi escritura.
        flock($h, LOCK_EX);

        $cabeceras = fgetcsv($h);
        $filas = [];
        $cambiado = false;

        while ($cabeceras !== false && ($fila = fgetcsv($h)) !== false) {
            if (count($fila) !== count($cabeceras)) {
                continue;
            }
            $reto = array_combine($cabeceras, $fila);

            // Solo es "el reto que busco" si coinciden el id y el propietario
            if ($reto['id'] === $id && $reto['username'] === $username) {
                if ($accion === 'delete') {
                    $cambiado = true;
                    continue; // no lo meto en $filas, asi que desaparece
                }
                // Completar: solo si esta pendiente
                if ($accion === 'complete' && $reto['status'] === 'pending') {
                    $reto['status'] = 'done';
                    $cambiado = true;
                }
            }
            $filas[] = $reto; // el resto de filas (y los retos de otros) se quedan igual
        }

        // Solo reescribo el fichero si ha cambiado algo
        if ($cambiado) {
            rewind($h);      // vuelvo al principio del fichero
            ftruncate($h, 0); // lo vacio
            fputcsv($h, CABECERA_RETOS);
            foreach ($filas as $reto) {
                fputcsv($h, [$reto['id'], $reto['username'], $reto['title'], $reto['target'], $reto['status']]);
            }
            fflush($h);
        }

        flock($h, LOCK_UN);
        fclose($h);

        return $cambiado;
    }

    // Cuenta cuantos retos hay pendientes y cuantos completados.
    function countChallenges(array $retos): array
    {
        $cuenta = ['pending' => 0, 'done' => 0];
        foreach ($retos as $reto) {
            if (isset($cuenta[$reto['status']])) {
                $cuenta[$reto['status']]++;
            }
        }
        return $cuenta;
    }

    // ===============================================================
    // EJERCICIO 4: PANEL PERSONAL (cookies). Misma idea que preferences.php
    // y que cookieOpcion() / sumarVisita() de arriba.
    // ===============================================================

    // El alias es valido si tiene entre ALIAS_MIN y ALIAS_MAX caracteres
    function aliasValido(string $alias): bool
    {
        $largo = mb_strlen($alias);
        return $largo >= ALIAS_MIN && $largo <= ALIAS_MAX;
    }

    // Lee el alias de la cookie. Una cookie la puede editar el usuario, asi que la
    // vuelvo a validar: si no existe, no es texto o no cumple, devuelvo '' y se ignora.
    function aliasDeCookie(): string
    {
        $guardado = $_COOKIE['panel_alias'] ?? '';
        if (is_string($guardado) && aliasValido(trim($guardado))) {
            return trim($guardado);
        }
        return '';
    }

    // Lee un contador guardado en una cookie. Todo llega como texto, asi que lo valido como
    // entero >= 0. Si esta manipulada (letras, negativo...) cuenta como 0.
    function contadorDeCookie(string $nombre): int
    {
        $guardado = $_COOKIE[$nombre] ?? '0';
        $numero = is_string($guardado)
            ? filter_var($guardado, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
            : false;

        return $numero === false ? 0 : $numero;
    }
?>