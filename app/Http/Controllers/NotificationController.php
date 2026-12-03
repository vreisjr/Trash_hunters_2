<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Carbon\WeekDay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'feed');
        abort_unless(\in_array($tab, ['feed', 'marketplace'], true), 404);

        $query = $request->user()->notifications()->latest();

        if ($tab === 'marketplace') {
            $query->where(function (Builder $query): void {
                $query->where('data->post_type', 'marketplace')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull('data->post_type')
                            ->where(function (Builder $query): void {
                                $query->where('data->type', 'collection')
                                    ->orWhere('data->url', 'like', '%/dashboard%')
                                    ->orWhere('data->url', 'like', '%/historico/%');
                            });
                    });
            });
        } else {
            $query->where(function (Builder $query): void {
                $query->where('data->post_type', 'feed')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull('data->post_type')
                            ->where(function (Builder $query): void {
                                $query->whereNull('data->url')
                                    ->orWhere(function (Builder $query): void {
                                        $query->where('data->url', 'not like', '%/dashboard%')
                                            ->where('data->url', 'not like', '%/historico/%');
                                    });
                            });
                    });
            });
        }

        $notifications = $query->paginate(20)->withQueryString();
        $weekStartsAt = now()->startOfWeek(WeekDay::Monday->value);
        $monthStartsAt = now()->startOfMonth();
        $notificationGroups = $notifications->getCollection()->groupBy(
            static function (DatabaseNotification $notification) use ($weekStartsAt, $monthStartsAt): string {
                $createdAt = $notification->getAttribute('created_at');

                if ($createdAt === null) {
                    return 'older';
                }

                $createdAt = Carbon::parse($createdAt);

                if ($createdAt->greaterThanOrEqualTo($weekStartsAt)) {
                    return 'this_week';
                }

                if ($createdAt->greaterThanOrEqualTo($monthStartsAt)) {
                    return 'this_month';
                }

                return 'older';
            }
        );
        $actorNamesByNotification = $notifications->getCollection()
            ->mapWithKeys(fn (DatabaseNotification $notification): array => [
                $notification->getKey() => $this->actorNameFromNotification($notification),
            ]);
        $actorNames = $actorNamesByNotification
            ->filter()
            ->unique()
            ->values();
        $avatarUrlsByName = $actorNames->isEmpty()
            ? collect()
            : User::query()
                ->whereIn('name', $actorNames)
                ->get()
                ->keyBy('name');
        $notificationActors = $notifications->getCollection()->mapWithKeys(
            function (DatabaseNotification $notification) use ($actorNamesByNotification, $avatarUrlsByName): array {
                /** @var array<string, mixed> $data */
                $data = $notification->getAttribute('data');
                $actorName = $actorNamesByNotification->get($notification->getKey());
                $avatarUrl = $data['actor_avatar_url'] ?? null;

                if (! \is_string($avatarUrl)) {
                    $avatarUrl = \is_string($actorName)
                        ? $avatarUrlsByName->get($actorName)?->profilePhotoUrl()
                        : null;
                }

                return [
                    $notification->getKey() => [
                        'name' => $actorName,
                        'avatar_url' => $avatarUrl,
                    ],
                ];
            }
        );

        return view('pages.notifications.index', [
            'notifications' => $notifications,
            'notificationGroups' => $notificationGroups,
            'notificationActors' => $notificationActors,
            'tab' => $tab,
        ]);
    }

    private function actorNameFromNotification(DatabaseNotification $notification): ?string
    {
        /** @var array<string, mixed> $data */
        $data = $notification->getAttribute('data');
        $actorName = $data['actor_name'] ?? null;

        return \is_string($actorName)
            ? $actorName
            : $this->actorNameFromMessage($data['message'] ?? null);
    }

    private function actorNameFromMessage(mixed $message): ?string
    {
        if (! \is_string($message)) {
            return null;
        }

        if (\preg_match('/^(.+?)\s+(?:comentou|curtiu|publicou|demonstrou interesse)\b/u', $message, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
