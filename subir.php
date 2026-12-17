<?php

// Sube SOLO tus archivos a main, sin ramas ni Pull Requests.
// Uso: php subir.php TU_NOMBRE "mensaje del commit"

$nombre = strtolower($argv[1] ?? '');
$mensaje = trim($argv[2] ?? '');
$duenos = json_decode((string) file_get_contents(__DIR__.'/duenos.json'), true);
$personas = [...array_keys($duenos), 'darikson'];

if (! in_array($nombre, $personas, true) || $mensaje === '') {
    exit('Uso: php subir.php '.implode('|', $personas)." \"mensaje\"\n");
}
chdir(__DIR__);

function git(string ...$argumentos): array
{
    $proceso = proc_open(['git', ...$argumentos], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $tubos);
    $salida = stream_get_contents($tubos[1]);

    return [proc_close($proceso), $salida];
}

// Todo lo que no aparece en duenos.json es de Darikson.
function dueno(string $ruta, array $duenos): string
{
    foreach ($duenos as $persona => $patrones) {
        foreach ($patrones as $patron) {
            if (fnmatch($patron, $ruta)) {
                return $persona;
            }
        }
    }

    return 'darikson';
}

[$codigo, $raiz] = git('rev-parse', '--show-toplevel');
if ($codigo !== 0 || realpath(trim($raiz)) !== realpath(__DIR__)) {
    exit("Esta carpeta no es la raíz de un repositorio. Clona el proyecto desde GitHub.\n");
}
if (trim(git('branch', '--show-current')[1]) !== 'main') {
    exit("Cambia a main: git switch main\n");
}

git('reset', '--quiet');
$propios = $ajenos = [];
foreach (explode("\0", git('status', '--porcelain', '-z', '-uall', '--no-renames')[1]) as $linea) {
    if ($linea !== '') {
        $ruta = substr($linea, 3);
        dueno($ruta, $duenos) === $nombre ? $propios[] = $ruta : $ajenos[] = $ruta;
    }
}

if ($ajenos !== []) {
    echo "No se subió nada. Cambiaste archivos que no son tuyos:\n";
    foreach ($ajenos as $ruta) {
        echo "  - $ruta (de ".dueno($ruta, $duenos).")\n";
    }
    exit("Si el archivo ya existía: git restore RUTA. Si es nuevo, muévelo a tus carpetas o bórralo.\n");
}

if ($propios !== []) {
    git('add', '--all', '--', ...$propios);
    [$codigo, $salida] = git('commit', '-m', $mensaje);
    if ($codigo !== 0) {
        exit("No se pudo crear el commit:\n$salida");
    }
    echo count($propios)." archivo(s) en el commit.\n";
}

// Si otra persona subió primero, trae lo suyo y vuelve a intentar.
for ($intento = 1; $intento <= 5; $intento++) {
    [$codigo, $salida] = git('pull', '--rebase', 'origin', 'main');
    if ($codigo !== 0) {
        git('rebase', '--abort');
        exit("No se pudo traer lo de los demás. Tu commit sigue guardado en tu PC:\n$salida");
    }
    [$codigo, $salida] = git('push', 'origin', 'main');
    if ($codigo === 0) {
        exit("Listo: tu parte está en GitHub y ya tienes lo de los demás.\n");
    }
}
exit("No se pudo subir:\n$salida");
