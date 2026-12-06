<x-status-banner :status="$status" data-live="banner" />
<x-co-now-card :device="$device" :reading="$reading" :status="$status" :gauge-fraction="$gaugeFraction"
    data-live="co-now" class="lg:col-span-2" />
<x-device-status-card :device="$device" :status="$status" :online="$device->isOnline()" data-live="device" />
<x-activity-feed :events="$events" :telegram-connected="$telegramConnected" :cooldown-minutes="$cooldownMinutes"
    data-live="activity" />