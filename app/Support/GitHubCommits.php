<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use UnexpectedValueException;

class GitHubCommits
{
    public const PER_PAGE = 20;

    /**
     * @return Paginator<int, array{sha: string, title: string, body: string, author: string, date: CarbonImmutable}>
     *
     * @throws ConnectionException|RequestException|UnexpectedValueException
     */
    public function paginate(int $page, string $path, ?string $fragment = null): Paginator
    {
        $feed = $this->page($page);
        $items = collect($feed['commits'])->map(fn (array $commit) => [
            ...$commit,
            'date' => CarbonImmutable::parse($commit['date']),
        ]);

        return (new Paginator($items, self::PER_PAGE, $page, ['path' => $path, 'fragment' => $fragment]))
            ->hasMorePagesWhen($feed['has_more']);
    }

    /**
     * @return array{commits: list<array{sha: string, title: string, body: string, author: string, date: string}>, has_more: bool}
     */
    public function page(int $page): array
    {
        $repository = Config::string('services.github.repository');

        return Cache::remember('github:'.$repository.':commits:v2:'.$page, 300, function () use ($repository, $page) {
            $client = Http::acceptJson()
                ->withHeaders(['User-Agent' => 'Eduno', 'X-GitHub-Api-Version' => '2022-11-28'])
                ->connectTimeout(3)
                ->timeout(8);
            $token = Config::string('services.github.token');

            if ($token !== '') {
                $client->withToken($token);
            }

            $response = $client->get('https://api.github.com/repos/'.$repository.'/commits', [
                'per_page' => self::PER_PAGE,
                'page' => $page,
            ])->throw();
            $validator = Validator::make(['commits' => $response->json()], [
                'commits' => ['present', 'array', 'list'],
                'commits.*.sha' => ['required', 'string', 'regex:/\A[a-f0-9]{40}\z/'],
                'commits.*.commit.message' => ['required', 'string'],
                'commits.*.commit.author.name' => ['required', 'string'],
                'commits.*.commit.committer.date' => ['required', 'date_format:Y-m-d\TH:i:s\Z'],
            ]);

            if ($validator->fails()) {
                throw new UnexpectedValueException('GitHub returned an invalid commit feed.');
            }

            /** @var list<array{sha: string, commit: array{message: string, author: array{name: string}, committer: array{date: string}}}> $commits */
            $commits = $validator->validated()['commits'];

            return [
                'commits' => collect($commits)->map(function (array $commit) {
                    $message = explode("\n", $commit['commit']['message'], 2);

                    return [
                        'sha' => $commit['sha'],
                        'title' => $message[0],
                        'body' => trim($message[1] ?? ''),
                        'author' => $commit['commit']['author']['name'],
                        'date' => $commit['commit']['committer']['date'],
                    ];
                })->sortByDesc('date')->values()->all(),
                'has_more' => str_contains($response->header('Link'), 'rel="next"'),
            ];
        });
    }
}
