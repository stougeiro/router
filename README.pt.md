[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Router

Um router minimalista e de alta performance para PHP 8.3+, focado exclusivamente
em resolução de rotas. Ele retorna um controller e variáveis — nada mais.
Middleware, tratamento de request e geração de response ficam intencionalmente
em componentes dedicados, mantendo o roteamento previsível, rápido e fácil de
raciocinar.

## ✨ Recursos

- **Responsabilidade única**  
  Resolve rotas e retorna controller + variáveis. Sem middleware, sem tratamento
  de request e sem geração de response.

- **Performance primeiro**  
  Indexação por quantidade de segmentos, retorno antecipado e regex pré-compilada
  garantem overhead mínimo por request.

- **Cache duplo**  
  Handlers file e SQLite com modo associativo configurável (array ou objeto).

- **Segurança de tipos**  
  Compatível com PHPStan nível 9 e tipagem estrita em todo o pacote.

- **Roteamento declarativo**  
  Rotas definidas exclusivamente por arquivos organizados, sem mutação dinâmica.

- **Agnóstico de framework**  
  Funciona com qualquer handler de request ou engine de roteamento.

- **Arquitetura modular**  
  Coleções de rotas podem ser carregadas de vários arquivos, separando módulos.

---

## 📦 Instalação

```bash
composer require stougeiro/router
```

## 🚀 Exemplo de uso

```php
use STDW\Cache\Cache;
use STDW\Cache\CacheConfig;
use STDW\Http\Router\RouteCollection;
use STDW\Http\Router\Router;

$cache = new Cache(new CacheConfig([
    'handler' => 'sqlite',
    'storage' => __DIR__ . '/cache',
    'associative' => true,
]));

$collection = new RouteCollection($cache);
$collection->load(__DIR__ . '/routes.php');

$router = new Router($collection, $cache);

// Sem cache:
// $router = new Router($collection);
$route = $router->match($request);

// $route->getController() → classe do controller
// $route->getVariables() → ['id' => '123']
```

### Exemplo de arquivo de rotas

```php
<?php

return [
    '/users' => App\Controllers\UserController::class,
    '/users/{id:num}' => [App\Controllers\UserController::class => 'users.show'],
    '/posts/{slug:slug}' => [App\Controllers\PostController::class => 'posts.show'],
];
```

---

## 🧠 Por quê?

Porque roteamento é um dos blocos centrais de qualquer aplicação HTTP — e ainda
assim muitos routers misturam responsabilidades como carregamento de rotas,
geração de URL, matching, tratamento de request e configuração.

Este pacote adota outra abordagem:

- RouteCollection é o único ponto de entrada para rotas.
- Router é um matcher puro.
- Route é o resultado resolvido.
- Middleware e tratamento de request ficam em componentes dedicados.

Ao impor separação estrita de responsabilidades, o roteamento fica:

- previsível
- modular
- amigável a cache
- fácil de raciocinar
- fácil de integrar em qualquer framework

O objetivo é oferecer um router que:

- evita abstrações desnecessárias,
- permanece previsível e fácil de depurar,
- funciona em qualquer ambiente (CLI, web, microsserviços),
- e pode ser estendido com storages customizados quando necessário.

---

## 🤝 Contribuições

Contribuições são bem-vindas.
Fique à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
