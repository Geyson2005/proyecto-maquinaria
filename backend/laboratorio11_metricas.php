<?php

// Medición del código propio. No carga Laravel, no consulta la base de datos ni modifica la aplicación.
require __DIR__.'/vendor/autoload.php';

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

function recorrer(Node|array|null $valor, callable $visitar): void
{
    if (is_array($valor)) {
        foreach ($valor as $elemento) {
            if ($elemento instanceof Node) {
                recorrer($elemento, $visitar);
            }
        }
    } elseif ($valor instanceof Node) {
        if ($visitar($valor) === false) {
            return;
        }
        foreach ($valor->getSubNodeNames() as $nombre) {
            $hijo = $valor->$nombre;
            if ($hijo instanceof Node || is_array($hijo)) {
                recorrer($hijo, $visitar);
            }
        }
    }
}

// El grafo representa el flujo intraprocedimental; cada cierre se mide por separado.
final class GrafoLaboratorio
{
    public array $nodos = [];

    public array $aristas = [];

    public int $salida;

    public function nodo(string $tipo, int $linea = 0): int
    {
        $id = count($this->nodos);
        $this->nodos[$id] = ['tipo' => $tipo, 'linea' => $linea];

        return $id;
    }

    public function unir(int $desde, int $hasta, string $rama = ''): void
    {
        // Se conservan las dos aristas de una condición aunque lleguen al mismo bloque.
        $this->aristas[] = [$desde, $hasta, $rama];
    }

    public function expresion(?Node $nodo, int $siguiente): int
    {
        if ($nodo === null || $nodo instanceof Expr\Closure || $nodo instanceof Expr\ArrowFunction) {
            return $siguiente;
        }
        if ($nodo instanceof Expr\Throw_) {
            $salto = $this->nodo('throw', $nodo->getStartLine());
            $this->unir($salto, $this->salida);

            return $this->expresion($nodo->expr, $salto);
        }
        if ($nodo instanceof Expr\Ternary) {
            return $this->condicion($nodo->cond, $this->expresion($nodo->if, $siguiente), $this->expresion($nodo->else, $siguiente));
        }
        if ($nodo instanceof Expr\BinaryOp\BooleanAnd || $nodo instanceof Expr\BinaryOp\BooleanOr
            || $nodo instanceof Expr\BinaryOp\LogicalAnd || $nodo instanceof Expr\BinaryOp\LogicalOr) {
            $derecha = $this->expresion($nodo->right, $siguiente);

            return $nodo instanceof Expr\BinaryOp\BooleanAnd || $nodo instanceof Expr\BinaryOp\LogicalAnd
                ? $this->condicion($nodo->left, $derecha, $siguiente)
                : $this->condicion($nodo->left, $siguiente, $derecha);
        }
        if ($nodo instanceof Expr\BinaryOp\Coalesce || $nodo instanceof Expr\AssignOp\Coalesce) {
            $izquierda = $nodo instanceof Expr\BinaryOp\Coalesce ? $nodo->left : $nodo->var;
            $derecha = $nodo instanceof Expr\BinaryOp\Coalesce ? $nodo->right : $nodo->expr;
            $decision = $this->nodo('?? / ??=', $nodo->getStartLine());
            $this->unir($decision, $siguiente, 'definido');
            $this->unir($decision, $this->expresion($derecha, $siguiente), 'nulo');

            return $this->expresion($izquierda, $decision);
        }
        if ($nodo instanceof Expr\NullsafeMethodCall || $nodo instanceof Expr\NullsafePropertyFetch) {
            $decision = $this->nodo('?->', $nodo->getStartLine());
            $args = $nodo instanceof Expr\NullsafeMethodCall ? $this->expresiones($nodo->args, $siguiente) : $siguiente;
            $this->unir($decision, $siguiente, 'nulo');
            $this->unir($decision, $args, 'objeto');

            return $this->expresion($nodo->var, $decision);
        }
        if ($nodo instanceof Expr\Match_) {
            $decision = $this->nodo('match', $nodo->getStartLine());
            $hayDefault = false;
            foreach ($nodo->arms as $rama) {
                $hayDefault = $hayDefault || $rama->conds === null;
                $destino = $this->expresion($rama->body, $siguiente);
                foreach ($rama->conds ?? [null] as $condicion) {
                    $this->unir($decision, $destino, $condicion === null ? 'default' : 'alternativa');
                }
            }
            if (! $hayDefault) {
                $this->unir($decision, $this->salida, 'sin coincidencia: UnhandledMatchError');
            }

            return $this->expresion($nodo->cond, $decision);
        }
        $hijos = [];
        foreach ($nodo->getSubNodeNames() as $nombre) {
            $valor = $nodo->$nombre;
            if ($valor instanceof Node) {
                $hijos[] = $valor;
            } elseif (is_array($valor)) {
                foreach ($valor as $hijo) {
                    if ($hijo instanceof Node) {
                        $hijos[] = $hijo;
                    }
                }
            }
        }

        return $this->expresiones($hijos, $siguiente);
    }

    public function expresiones(array $nodos, int $siguiente): int
    {
        foreach (array_reverse($nodos) as $nodo) {
            $siguiente = $this->expresion($nodo, $siguiente);
        }

        return $siguiente;
    }

    public function condicion(Node $expresion, int $verdadero, int $falso): int
    {
        if ($expresion instanceof Expr\BooleanNot) {
            return $this->condicion($expresion->expr, $falso, $verdadero);
        }
        if ($expresion instanceof Expr\BinaryOp\BooleanAnd || $expresion instanceof Expr\BinaryOp\LogicalAnd) {
            return $this->condicion($expresion->left, $this->condicion($expresion->right, $verdadero, $falso), $falso);
        }
        if ($expresion instanceof Expr\BinaryOp\BooleanOr || $expresion instanceof Expr\BinaryOp\LogicalOr) {
            return $this->condicion($expresion->left, $verdadero, $this->condicion($expresion->right, $verdadero, $falso));
        }
        $decision = $this->nodo('condición', $expresion->getStartLine());
        $this->unir($decision, $verdadero, 'sí');
        $this->unir($decision, $falso, 'no');

        return $this->expresion($expresion, $decision);
    }

    public function bloque(array $sentencias, int $siguiente, ?int $salirBucle = null, ?int $continuarBucle = null): int
    {
        foreach (array_reverse($sentencias) as $s) {
            if ($s instanceof Stmt\If_) {
                $alternativa = $s->else ? $this->bloque($s->else->stmts, $siguiente, $salirBucle, $continuarBucle) : $siguiente;
                foreach (array_reverse($s->elseifs) as $otro) {
                    $alternativa = $this->condicion($otro->cond, $this->bloque($otro->stmts, $siguiente, $salirBucle, $continuarBucle), $alternativa);
                }
                $siguiente = $this->condicion($s->cond, $this->bloque($s->stmts, $siguiente, $salirBucle, $continuarBucle), $alternativa);
            } elseif ($s instanceof Stmt\Foreach_ || $s instanceof Stmt\While_ || $s instanceof Stmt\Do_ || $s instanceof Stmt\For_) {
                $cabecera = $this->nodo('bucle', $s->getStartLine());
                $continuar = $s instanceof Stmt\For_ ? $this->expresiones($s->loop, $cabecera) : $cabecera;
                $cuerpo = $this->bloque($s->stmts, $continuar, $siguiente, $continuar);
                if ($s instanceof Stmt\Foreach_) {
                    $this->unir($cabecera, $cuerpo, 'elemento');
                    $this->unir($cabecera, $siguiente, 'fin');
                    $siguiente = $this->expresion($s->expr, $cabecera);
                } else {
                    $condicion = $s instanceof Stmt\For_ ? ($s->cond[count($s->cond) - 1] ?? null) : $s->cond;
                    $destino = $condicion ? $this->condicion($condicion, $cuerpo, $siguiente) : $cuerpo;
                    $this->unir($cabecera, $destino);
                    $siguiente = $s instanceof Stmt\Do_ ? $cuerpo : $cabecera;
                    if ($s instanceof Stmt\For_) {
                        $siguiente = $this->expresiones($s->init, $siguiente);
                    }
                }
            } elseif ($s instanceof Stmt\TryCatch) {
                // finally es lineal en el código analizado. No se modelan excepciones implícitas de cada llamada.
                $continuacion = $s->finally ? $this->bloque($s->finally->stmts, $siguiente, $salirBucle, $continuarBucle) : $siguiente;
                $normal = $this->bloque($s->stmts, $continuacion, $salirBucle, $continuarBucle);
                if ($s->catches) {
                    $decision = $this->nodo('try/catch', $s->getStartLine());
                    $this->unir($decision, $normal, 'normal');
                    foreach ($s->catches as $captura) {
                        $this->unir($decision, $this->bloque($captura->stmts, $continuacion, $salirBucle, $continuarBucle), 'catch');
                    }
                    $normal = $decision;
                }
                $siguiente = $normal;
            } elseif ($s instanceof Stmt\Return_) {
                $retorno = $this->nodo('return', $s->getStartLine());
                $this->unir($retorno, $this->salida);
                $siguiente = $this->expresion($s->expr, $retorno);
            } elseif ($s instanceof Stmt\Break_ || $s instanceof Stmt\Continue_) {
                if ($s->num !== null) {
                    throw new RuntimeException('Salto multinivel no soportado');
                }
                $salto = $this->nodo($s instanceof Stmt\Break_ ? 'break' : 'continue', $s->getStartLine());
                $this->unir($salto, ($s instanceof Stmt\Break_ ? $salirBucle : $continuarBucle) ?? $this->salida);
                $siguiente = $salto;
            } elseif ($s instanceof Stmt\Switch_ || $s instanceof Stmt\Goto_ || $s instanceof Stmt\Function_) {
                throw new RuntimeException('Estructura no soportada: '.$s->getType());
            } elseif (! $s instanceof Stmt\Nop) {
                $lineal = $this->nodo($s->getType(), $s->getStartLine());
                $this->unir($lineal, $siguiente);
                $siguiente = $this->expresion($s, $lineal);
            }
        }

        return $siguiente;
    }

    public function medir(Node $metodo): array
    {
        $entrada = $this->nodo('entrada');
        $this->salida = $this->nodo('salida común');
        $inicio = $metodo instanceof Expr\ArrowFunction
            ? $this->expresion($metodo->expr, $this->salida)
            : $this->bloque($metodo->stmts ?? [], $this->salida);
        $this->unir($entrada, $inicio);
        $visitados = [];
        $pendientes = [$entrada];
        while ($pendientes) {
            $actual = array_pop($pendientes);
            if (isset($visitados[$actual])) {
                continue;
            }
            $visitados[$actual] = true;
            foreach ($this->aristas as [$origen, $destino]) {
                if ($origen === $actual) {
                    $pendientes[] = $destino;
                }
            }
        }
        $aristas = array_values(array_filter($this->aristas, fn ($a) => isset($visitados[$a[0]])));
        $nodos = array_intersect_key($this->nodos, $visitados);
        $salidas = array_count_values(array_column($aristas, 0));
        $decisiones = array_filter($nodos, fn ($n, $id) => ($salidas[$id] ?? 0) > 1, ARRAY_FILTER_USE_BOTH);

        return ['E' => count($aristas), 'N' => count($nodos), 'P' => 1,
            'M' => count($aristas) - count($nodos) + 2,
            'decisiones' => $decisiones, 'nodos' => $nodos, 'aristas' => $aristas];
    }
}

function capa(string $ruta): string
{
    foreach (['Http/Controllers' => 'Controller', 'Services' => 'Service', 'Http/Requests' => 'Request',
        'Http/Resources' => 'Resource', 'Http/Middleware' => 'Middleware', 'Models' => 'Model',
        'Policies' => 'Policy', 'Enums' => 'Enum', 'Exceptions' => 'Exception', 'Providers' => 'Provider',
        'Console/Commands' => 'Command', 'database/factories' => 'Factory', 'database/seeders' => 'Seeder',
        'database/migrations' => 'Migration'] as $fragmento => $nombre) {
        if (str_contains($ruta, $fragmento)) {
            return $nombre;
        }
    }
    throw new RuntimeException('Capa desconocida: '.$ruta);
}

function contarLineas(string $codigo): array
{
    $sinComentarios = '';
    $tokensLogicos = [];
    foreach (token_get_all($codigo, TOKEN_PARSE) as $token) {
        $texto = is_array($token) ? $token[1] : $token;
        $comentario = is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true);
        $sinComentarios .= $comentario ? preg_replace('/[^\r\n]/', ' ', $texto) : $texto;
        if (! $comentario && (! is_array($token) || $token[0] !== T_WHITESPACE)) {
            $tokensLogicos[] = is_array($token) ? [$token[0], trim($texto)] : $texto;
        }
    }
    $lineas = explode("\n", str_replace("\r\n", "\n", $codigo));
    $limpias = explode("\n", str_replace("\r\n", "\n", $sinComentarios));
    if (end($lineas) === '') {
        array_pop($lineas);
        array_pop($limpias);
    }
    $blancos = $comentarios = 0;
    foreach ($lineas as $i => $linea) {
        if (trim($linea) === '') {
            $blancos++;
        } elseif (trim($limpias[$i]) === '') {
            $comentarios++;
        }
    }

    return ['total' => count($lineas), 'blancos' => $blancos, 'comentarios' => $comentarios,
        'LOC' => count($lineas) - $blancos - $comentarios,
        'huella_logica' => hash('sha256', serialize($tokensLogicos)), 'sha256' => hash('sha256', $codigo)];
}

$analizador = (new ParserFactory)->createForHostVersion();
$archivos = [];
foreach (['app', 'database'] as $carpeta) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/'.$carpeta)) as $archivo) {
        if ($archivo->isFile() && $archivo->getExtension() === 'php') {
            $archivos[] = $archivo->getPathname();
        }
    }
}
sort($archivos);
$resultado = ['fecha' => date('c'), 'clases' => []];
foreach ($archivos as $archivo) {
    $codigo = file_get_contents($archivo);
    $ruta = str_replace('\\', '/', substr($archivo, strlen(__DIR__) + 1));
    $arbol = $analizador->parse($codigo);
    $recorrido = new NodeTraverser;
    $recorrido->addVisitor(new NameResolver);
    $arbol = $recorrido->traverse($arbol);
    recorrer($arbol, function (Node $clase) use (&$resultado, $codigo, $ruta) {
        if (! $clase instanceof Stmt\ClassLike) {
            return null;
        }
        $nombre = $clase->name?->toString() ?? pathinfo($ruta, PATHINFO_FILENAME).' [anónima]';
        $completo = isset($clase->namespacedName) ? $clase->namespacedName->toString() : $nombre;
        $dependencias = [];
        recorrer($clase, function (Node $n) use (&$dependencias, $completo) {
            if ($n instanceof Node\Name && str_contains($n->toString(), '\\') && $n->toString() !== $completo) {
                $dependencias[$n->toString()] = true;
            }
        });
        $metodos = [];
        foreach ($clase->getMethods() as $metodo) {
            $metodos[] = ['nombre' => $metodo->name->toString(), 'tipo' => 'método', 'linea' => $metodo->getStartLine(),
                'fin' => $metodo->getEndLine()] + (new GrafoLaboratorio)->medir($metodo);
            $numero = 0;
            recorrer($metodo, function (Node $n) use (&$metodos, &$numero, $metodo) {
                if ($n instanceof Expr\Closure || $n instanceof Expr\ArrowFunction) {
                    $numero++;
                    $metodos[] = ['nombre' => $metodo->name->toString().' / cierre '.$numero, 'tipo' => 'cierre',
                        'linea' => $n->getStartLine(), 'fin' => $n->getEndLine()] + (new GrafoLaboratorio)->medir($n);
                }
            });
        }
        $resultado['clases'][] = ['capa' => capa($ruta), 'clase' => $nombre, 'nombre_completo' => $completo,
            'archivo' => $ruta, 'linea' => $clase->getStartLine(), 'fin' => $clase->getEndLine(),
            'dependencias' => array_keys($dependencias), 'metodos' => $metodos] + contarLineas($codigo);

        return false;
    });
}
$destino = $argv[1] ?? __DIR__.'/laboratorio11_metricas.json';
file_put_contents($destino, json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo count($resultado['clases'])." clases medidas: {$destino}\n";
