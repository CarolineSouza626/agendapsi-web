<?php

declare(strict_types=1);

$database = dirname(__DIR__) . '/database/agendapsi.sqlite';

if (is_file($database)) {
    unlink($database);
    echo "Banco removido com sucesso.\n";
} else {
    echo "Nenhum banco encontrado.\n";
}

echo "Abra o sistema novamente para recriar os dados de demonstração.\n";
