<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Single catalog of permissions (`module.action`). Roles are only bundles of these.
 */
enum Permission: string
{
    case StaffManage = 'staff.manage';
    case StaffManageAdmins = 'staff.manage_admins';
    case SettingsManage = 'settings.manage';
    case FinanceViewGlobal = 'finance.view_global';
    case ExpensesManage = 'expenses.manage';
    case PayrollManage = 'payroll.manage';
    case CashViewAll = 'cash.view_all';
    case ExchangeRatesManage = 'exchange_rates.manage';
    case AuditView = 'audit.view';
    case OwnersView = 'owners.view';
    case OwnersCreate = 'owners.create';
    case OwnersUpdate = 'owners.update';
    case PatientsView = 'patients.view';
    case PatientsViewAll = 'patients.view_all';
    case PatientsCreate = 'patients.create';
    case PatientsUpdate = 'patients.update';
    case CatalogManage = 'catalog.manage';
    case WaitingRoomView = 'waiting_room.view';
    case WaitingRoomViewAll = 'waiting_room.view_all';
    case WaitingRoomCheckIn = 'waiting_room.check_in';
    case WaitingRoomCall = 'waiting_room.call';
    case WaitingRoomReassign = 'waiting_room.reassign';
    case WaitingRoomManage = 'waiting_room.manage';
}
