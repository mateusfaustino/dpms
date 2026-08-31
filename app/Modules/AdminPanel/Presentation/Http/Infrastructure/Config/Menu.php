<?php

return [

    'menu' => [
        'dashboard' => [
            'name' => 'Dashboard',
            'icon' => 'dashboard',
            'route' => 'admin.dashboard',
            'permissions' => ['access_dashboard'],
        ],

        'customers' => [
            'name' => 'Pacientes',
            'icon' => 'customers',
            'route' => 'admin.patients',
            'permissions' => ['access_customers'],
            'submenu' => [
                [
                    'name' => 'Listar Pacientes',
                    'route' => 'admin.patients.list',
                    'permissions' => ['list_customers'],
                ],
                [
                    'name' => 'Cadastrar Paciente',
                    'route' => 'admin.patients.create',
                    'permissions' => ['create_customers'],
                ],
            ],
        ],
        'dentists' => [
            'name' => 'Dentistas',
            'icon' => 'dentists',
            'route' => 'admin.dentists.list',
            'permissions' => ['access_dentists'],
            'submenu' => [
                [
                    'name' => 'Listar Dentistas',
                    'route' => 'admin.dentists.list',
                    'permissions' => ['list_dentists'],
                ],
                [
                    'name' => 'Adicionar Dentistas',
                    'route' => 'admin.dentists.create',
                    'permissions' => ['create_dentists'],
                ],
            ],
        ],
        'cases' => [
            'name' => 'Casos Clínicos',
            'icon' => 'cases',
            'route' => 'admin.cases.list',
            'permissions' => ['access_cases'],
            'submenu' => [
                [
                    'name' => 'Listar Casos',
                    'route' => 'admin.cases.list',
                    'permissions' => ['list_cases'],
                ],
                [
                    'name' => 'Adicionar Caso',
                    'route' => 'admin.cases.create',
                    'permissions' => ['create_cases'],
                ],
            ],
        ],
        'production' => [
            'name' => 'Produção',
            'icon' => 'production',
            'route' => 'admin.production.stages.index',
            'permissions' => ['access_production'],
            'submenu' => [
                [
                    'name' => 'Etapas de Produção',
                    'route' => 'admin.production.stages.index',
                    'permissions' => ['list_production_stages'],
                ],
                [
                    'name' => 'Linha de Produção',
                    'route' => 'admin.production.line',
                    'permissions' => ['access_production_line'],
                ],
                [
                    'name' => 'Kanban',
                    'route' => 'admin.production.kanban',
                    'permissions' => ['access_production_kanban'],
                ],
            ],
        ],
    ],

];
