<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingNotification extends Model
{
    public const string TYPE_OVERDUE_BORROW = 'overdue_borrow';

    public const string TYPE_RETURNED_BORROW = 'returned_borrow';

    public const string TYPE_AVAILABLE_RESERVATION = 'available_reservation';

    public const string TYPE_EXPIRED_RESERVATION = 'expired_reservation';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_QUEUED = 'queued';

    public const string STATUS_SENT = 'sent';

    protected $fillable = [
        'notification_type',
        'deduplication_key',
        'user_id',
        'borrow_id',
        'reserve_id',
        'status',
    ];
}
