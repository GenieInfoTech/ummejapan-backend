<?php

namespace Botble\CarManager\Models\Scopes;

use Botble\Base\Facades\AdminHelper;
use Botble\CarManager\Enums\ModerationStatusEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\App;

class ApprovedCarScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (AdminHelper::isInAdmin() || App::runningInConsole()) {
            return;
        }

        $enabledPostApproval = CarManagerHelper::isEnabledPostApproval();

        if ($enabledPostApproval) {
            $builder->where(function ($query): void {
                $query->where('moderation_status', ModerationStatusEnum::APPROVED);
            });
        }
    }
}
