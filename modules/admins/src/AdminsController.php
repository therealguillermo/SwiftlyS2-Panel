<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Controllers\Controller;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Phrase;
use App\Core\Support\SteamId;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * Admin -> Admins & groups.
 *
 * @phpstan-import-type Entry from AdminEditor
 */
final class AdminsController extends Controller
{
    private const string MANAGE = 'admins.admins.manage';
    private const string EXCLUDE = 'admins.exclusions.manage';

    /** What the plugin and its companions ask for in the game, to pick from; any other can be typed. */
    private const array KNOWN = [
        'admins.*', 'admins.commands.*', 'admins.commands.admin', 'admins.commands.ban', 'admins.commands.globalban', 'admins.commands.unban', 'admins.commands.globalunban', 'admins.commands.excludeipban',
        'admins.commands.kick', 'admins.commands.gag', 'admins.commands.mute', 'admins.commands.silence', 'admins.commands.sessions', 'admins.commands.who', 'admins.commands.map', 'admins.commands.rcon',
        'admins.command.admins', 'admins.command.groups', 'admins.command.reloadadmins', 'admins.chat', 'admins.notify', 'vipcore.manage', 'economy.admin', 'shopcore.admin.credits', 'vip',
    ];

    public function admins(): Response
    {
        return $this->page('list');
    }

    public function groups(): Response
    {
        return $this->page('groups');
    }

    public function exclusions(): Response
    {
        return $this->page('exclusions');
    }

    /**
     * @param ?string $id an admin's SteamID or a group's name; null for a new one
     * @param Entry|null $entered what was sent and refused
     */
    public function form(string $type, ?string $id, ?array $entered = null, ?Phrase $refused = null, string $newId = ''): Response
    {
        $this->require(self::MANAGE);
        $access = $this->c->get(AdminAccess::class);
        $stored = $id === null ? null : self::entry($access, $type, $id) ?? throw HttpException::notFound('admins.no.entry');

        return $this->view('admins::admin-edit', [
            'type' => $type,
            'id' => $id,
            'newId' => $newId,
            'entry' => $entered ?? ($stored ?? ['name' => '', 'permissions' => [], 'servers' => [], 'immunity' => 0]) + ['groups' => []],
            'refused' => $refused,
            'editable' => $stored === null || $this->c->get(AccessPolicy::class)->canEdit(
                $this->user(),
                $type === 'admin' ? $id : null,
                $stored['immunity'],
            ),
            'access' => $access,
            'servers' => $this->c->get(Punishments::class)->servers(),
            'known' => self::KNOWN,
        ], $refused === null ? 200 : 422);
    }

    public function save(Request $request, string $type, ?string $id): Response
    {
        $this->require(self::MANAGE);
        $access = $this->c->get(AdminAccess::class);
        $entry = [
            'name' => $request->post('name'),
            'permissions' => self::texts(preg_split('/[\s,]+/', $request->post('permissions')) ?: []),
            'groups' => self::texts($request->postArray('groups')),
            'servers' => $request->post('everywhere') === '1' ? array_map(
                strval(...),
                array_keys($this->c->get(Punishments::class)->servers()),
            ) : self::texts($request->postArray('servers')),
            'immunity' => ctype_digit($request->post('immunity')) ? (int) $request->post('immunity') : -1,
        ];
        $editor = $this->c->get(AdminEditor::class);
        $before = $id === null ? null : self::entry($access, $type, $id);
        try {
            $saved = $type === 'admin' ? $editor->saveAdmin($this->user(), $id, $request->post('steamid'), $entry) : $editor->saveGroup($this->user(), $id, $entry);
        } catch (InvalidArgumentException $e) {
            return $this->form(
                $type,
                $id,
                ['name' => $entry['name'] === '' ? ($before['name'] ?? '') : $entry['name']] + $entry,
                Phrase::of($e),
                $request->post('steamid'),
            );
        }
        $this->audit(
            $request,
            "admins.$type." . ($id === null ? 'create' : 'update'),
            $type === 'admin' ? 'player' : 'group',
            $saved,
            ['before' => $before, 'after' => $entry],
        );

        return $this->to(self::list($type), flash: 'admins.edit.saved');
    }

    public function delete(Request $request, string $type, string $id): Response
    {
        $this->require(self::MANAGE);
        $access = $this->c->get(AdminAccess::class);
        $before = self::entry($access, $type, $id) ?? throw HttpException::notFound('admins.no.entry');
        $editor = $this->c->get(AdminEditor::class);
        try {
            $type === 'admin' ? $editor->deleteAdmin($this->user(), $id) : $editor->deleteGroup($this->user(), $id);
        } catch (InvalidArgumentException $e) {
            return $this->to(self::list($type), flash: Phrase::of($e), tone: 'danger');
        }
        $this->audit($request, "admins.$type.delete", $type === 'admin' ? 'player' : 'group', $id, ['before' => $before]);

        return $this->to(self::list($type), flash: new Phrase('admins.edit.removed', ['name' => $before['name']]));
    }

    public function exclude(Request $request): Response
    {
        $this->require(self::EXCLUDE);
        $steamId = SteamId::parse($request->post('steamid'));
        if ($steamId === null) {
            return $this->to('admins.exclusions', flash: 'error.notsteam', tone: 'danger');
        }
        try {
            $this->c->get(AdminEditor::class)->exclude($this->user(), $steamId, $this->c->get(Sessions::class)->names([$steamId])[$steamId] ?? '');
        } catch (InvalidArgumentException $e) {
            return $this->to('admins.exclusions', flash: Phrase::of($e), tone: 'danger');
        }
        $this->audit($request, 'admins.exclusion.create', 'player', $steamId);

        return $this->to('admins.exclusions', flash: 'admins.exclusions.done');
    }

    public function removeExclusion(Request $request): Response
    {
        $this->require(self::EXCLUDE);
        $steamId = SteamId::parse($request->post('steamid')) ?? throw HttpException::notFound('error.notsteam');
        $before = array_column(
            $this->c->get(AdminAccess::class)->exclusions(),
            null,
            'steamId',
        )[$steamId] ?? throw HttpException::notFound('admins.no.exclusion');
        $this->c->get(AdminEditor::class)->removeExclusion($steamId);
        $this->audit($request, 'admins.exclusion.delete', 'player', $steamId, ['before' => $before]);

        return $this->to('admins.exclusions', flash: 'admins.exclusions.removed');
    }

    private function page(string $tab): Response
    {
        return $this->view("admins::admin-$tab", [
            'access' => $this->c->get(AdminAccess::class),
            'servers' => $this->c->get(Punishments::class)->servers(),
            'mayExclude' => $this->user()->can(self::EXCLUDE),
        ]);
    }

    private static function list(string $type): string
    {
        return $type === 'admin' ? 'admins.list' : 'admins.groups';
    }

    private function require(string $permission): void
    {
        $this->user()->can($permission) || throw HttpException::forbidden($permission);
    }

    /**
     * @param array<array-key, mixed> $values
     * @return list<string> trimmed, each once
     */
    private static function texts(array $values): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', $values),
            static fn (string $v): bool => $v !== '',
        )));
    }

    /** @return array{name: string, permissions: list<string>, groups?: list<string>, servers: list<string>, immunity: int}|null */
    private static function entry(AdminAccess $access, string $type, string $id): ?array
    {
        return $type === 'admin' ? $access->admins()[$id] ?? null : $access->groups()[AdminAccess::fold($id)] ?? null;
    }
}
