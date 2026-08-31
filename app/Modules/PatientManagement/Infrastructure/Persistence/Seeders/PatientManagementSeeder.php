<?php

namespace App\Modules\PatientManagement\Infrastructure\Persistence\Seeders;

use App\Modules\PatientManagement\Infrastructure\Persistence\Models\EloquentPacienteModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PatientManagementSeeder extends Seeder
{
    /**
     * Run the database seeds for the PatientManagement module.
     */
    public function run(): void
    {
        $nomes = [
            'Ana Clara Souza',
            'Bruno Henrique Lima',
            'Camila Ferreira Alves',
            'Daniel Costa Martins',
            'Eduarda Pereira Rocha',
            'Felipe Andrade Gomes',
            'Gabriela Santos Ribeiro',
            'Henrique Oliveira Melo',
            'Isabela Moreira Castro',
            'Joao Pedro Nunes',
            'Karina Batista Cardoso',
            'Lucas Almeida Barbosa',
            'Mariana Teixeira Ramos',
            'Nicolas Vieira Pinto',
            'Olivia Carvalho Dias',
            'Paulo Cesar Mendes',
            'Renata Lopes Azevedo',
            'Sergio Matos Fernandes',
            'Tatiana Correia Freitas',
            'Vinicius Martins Farias',
            'Amanda Rodrigues Silva',
            'Beatriz Cunha Moura',
            'Carlos Eduardo Rocha',
            'Diego Fernandes Lima',
            'Elaine Martins Costa',
            'Fabio Henrique Souza',
            'Giovana Ribeiro Alves',
            'Helena Batista Melo',
            'Igor Carvalho Pinto',
            'Juliana Moreira Ramos',
            'Kevin Nogueira Santos',
            'Larissa Teixeira Dias',
            'Mateus Oliveira Castro',
            'Natalia Ferreira Gomes',
            'Otavio Correia Mendes',
            'Patricia Barbosa Lima',
            'Rafael Santos Rocha',
            'Sabrina Vieira Freitas',
            'Thiago Almeida Cardoso',
            'Valeria Costa Martins',
            'William Pereira Souza',
            'Yasmin Andrade Melo',
            'Aline Nunes Ribeiro',
            'Breno Matos Dias',
            'Cristina Lopes Silva',
            'Douglas Carvalho Alves',
            'Erica Fernandes Rocha',
            'Fernando Batista Costa',
            'Gisele Moreira Mendes',
            'Hugo Oliveira Ramos',
            'Ingrid Ferreira Castro',
            'Jonas Teixeira Lima',
            'Kelly Santos Pinto',
            'Leonardo Barbosa Freitas',
            'Monica Correia Dias',
            'Nelson Andrade Silva',
            'Priscila Nogueira Rocha',
            'Rodrigo Carvalho Melo',
            'Simone Martins Souza',
            'Vanessa Batista Lima',
            'Wagner Pereira Alves',
            'Alice Freitas Castro',
            'Bianca Ribeiro Costa',
            'Caio Mendes Rocha',
            'Debora Oliveira Silva',
            'Emanuel Fernandes Dias',
            'Flavia Santos Gomes',
            'Gustavo Teixeira Melo',
            'Heitor Andrade Lima',
            'Iara Barbosa Castro',
            'Jean Correia Rocha',
            'Katia Martins Silva',
            'Leandro Ferreira Costa',
            'Michele Nunes Dias',
            'Nayara Oliveira Melo',
            'Osvaldo Santos Rocha',
            'Pamela Ribeiro Silva',
            'Ricardo Batista Costa',
            'Sandra Fernandes Lima',
            'Tiago Carvalho Dias',
            'Ursula Moreira Rocha',
            'Vitor Andrade Silva',
            'Wesley Martins Costa',
            'Xavier Pereira Lima',
            'Yuri Santos Dias',
            'Zelia Ferreira Rocha',
            'Arthur Barbosa Melo',
            'Bruna Correia Silva',
            'Cesar Oliveira Costa',
            'Denise Martins Rocha',
            'Enzo Ribeiro Lima',
            'Fernanda Batista Dias',
            'Gabriel Carvalho Melo',
            'Heloisa Santos Costa',
            'Ivan Ferreira Lima',
            'Julia Moreira Dias',
            'Kaique Andrade Rocha',
            'Luana Barbosa Costa',
            'Murilo Correia Lima',
            'Noemi Martins Dias',
        ];

        $casos = [
            'Consulta inicial para avaliacao clinica.',
            'Acompanhamento de exames de rotina.',
            'Primeira consulta odontologica.',
            'Retorno para revisao de tratamento.',
            'Triagem para atendimento ambulatorial.',
            'Consulta inicial com historico familiar.',
            'Avaliacao preventiva anual.',
            'Encaminhamento para especialidade.',
            'Cadastro para acompanhamento continuo.',
            'Consulta de rotina e orientacoes.',
        ];

        foreach ($nomes as $index => $nome) {
            $cpf = str_pad((string) ($index + 1), 11, '0', STR_PAD_LEFT);

            EloquentPacienteModel::query()->firstOrCreate(
                ['cpf' => $cpf],
                [
                    'id' => (string) Str::uuid(),
                    'active' => true,
                    'nome' => $nome,
                    'primeiro_caso' => $casos[$index % count($casos)],
                    'email' => 'paciente' . ($index + 1) . '@example.com',
                    'data_nascimento' => now()
                        ->subYears(rand(18, 80))
                        ->subDays(rand(0, 365))
                        ->format('Y-m-d'),
                ]
            );
        }
    }
}