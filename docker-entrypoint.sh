#!/bin/bash
set -e

# Instala as dependências (caso ainda não instaladas)
# if [ ! -d "vendor" ]; then
#     composer install
# fi

# Copia .env.sample se .env não existir
# if [ ! -f ".env" ] && [ -f ".env.sample" ]; then
#     cp .env.sample .env
# fi

# Executa comando padrão (por exemplo, servidor)
exec "$@"
