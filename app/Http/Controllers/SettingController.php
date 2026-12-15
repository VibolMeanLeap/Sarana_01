<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Settings;
use App\Models\User;
use App\Support\StoreDeliveryFee;
use App\Support\SecurePublicImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SettingController extends Controller
{
    /** Store profile and staff access workspace. */
    public function index()
    {
        $shop = Settings::query()->orderByDesc('id')->first();
        $deliveryFee = StoreDeliveryFee::current();

        $staffRoles = Role::query()
            ->whereIn(DB::raw('LOWER(role_name)'), ['admin', 'cashier'])
            ->orderBy('role_name')
            ->get();

        $staffRoleIds = $staffRoles->pluck('role_id');
        $masterAccount = User::query()->with('role')->where('master_store_key', 'default')->first();
        $staffAccounts = User::query()
            ->with('role')
            ->whereIn('role_id', $staffRoleIds)
            ->orderByRaw("CASE WHEN master_store_key = 'default' THEN 0 ELSE 1 END")
            ->orderByDesc('user_id')
            ->paginate(10)
            ->withQueryString();

        $staffTotal = User::query()->whereIn('role_id', $staffRoleIds)->count();
        $adminRoleIds = $staffRoles->filter(fn ($role) => strtolower((string) $role->role_name) === 'admin')->pluck('role_id');
        $cashierRoleIds = $staffRoles->filter(fn ($role) => strtolower((string) $role->role_name) === 'cashier')->pluck('role_id');
        $activeAdmins = User::query()->whereIn('role_id', $adminRoleIds)->where('status', 'active')->count();
        $activeCashiers = User::query()->whereIn('role_id', $cashierRoleIds)->where('status', 'active')->count();

        return view('admin.meanleap.setting', compact(
            'shop', 'staffRoles', 'staffAccounts', 'staffTotal', 'activeAdmins', 'activeCashiers', 'deliveryFee', 'masterAccount'
        ));
    }

    /** Create an administrator or cashier account from Settings. */
    public function storeStaffAccount(Request $request)
    {
        $this->normalizeStaffInput($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:200', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'role_id' => ['required', 'integer', 'exists:role,role_id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
            'role_id.required' => 'Please choose Administrator or Cashier.',
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);
        $roleName = strtolower(trim((string) $role->role_name));
        $this->ensureStaffRole($roleName);

        DB::transaction(function () use ($validated, $role) {
            User::create([
                'name' => trim($validated['name']),
                'username' => trim($validated['username']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'role_id' => $role->role_id,
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'],
            ]);
        });

        return redirect()->route('setting.list')->with('success', ucfirst($roleName).' account created successfully.');
    }

    /** Edit staff accounts only from the Settings workspace. */
    public function editStaffAccount(string $user_id)
    {
        $staff = $this->findStaffAccount($user_id);
        if ($staff->is_master_account) {
            abort_unless((int) auth()->id() === (int) $staff->user_id, 403,
                'Only the Master Account owner can edit this account.');
        }
        $staffRoles = Role::query()
            ->whereIn(DB::raw('LOWER(role_name)'), ['admin', 'cashier'])
            ->orderBy('role_name')
            ->get();

        return view('admin.meanleap.staff_edit', compact('staff', 'staffRoles'));
    }

    /** Update a staff account, with a stricter self-service path for the Master Account. */
    public function updateStaffAccount(Request $request, string $user_id)
    {
        $staff = $this->findStaffAccount($user_id);

        // The first active administrator who is the intended store owner explicitly
        // claims the unique Master Account slot from their own authenticated session.
        if ($request->boolean('claim_master_account')) {
            return $this->claimMasterAccount($request, $staff);
        }

        if ($staff->is_master_account) {
            abort_unless((int) auth()->id() === (int) $staff->user_id, 403,
                'Only the Master Account owner can edit this account.');

            return $this->updateMasterAccount($request, $staff);
        }

        $this->normalizeStaffInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:200', Rule::unique('users', 'username')->ignore($staff->user_id, 'user_id')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->user_id, 'user_id')],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($staff->user_id, 'user_id')],
            'role_id' => ['required', 'integer', 'exists:role,role_id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);
        $newRoleName = strtolower(trim((string) $role->role_name));
        $this->ensureStaffRole($newRoleName);
        $this->protectLastAdministrator($staff, $newRoleName, $validated['status']);

        DB::transaction(function () use ($staff, $validated, $role) {
            $staff->name = trim($validated['name']);
            $staff->username = trim($validated['username']);
            $staff->email = strtolower(trim($validated['email']));
            $staff->phone = trim($validated['phone']);
            $staff->role_id = $role->role_id;
            $staff->status = $validated['status'];

            if (! empty($validated['password'])) {
                $staff->password = Hash::make($validated['password']);
            }

            $staff->save();
        });

        return redirect()->route('setting.list')->with('success', 'Staff account updated successfully.');
    }

    /** Claim the one available Master Account slot for this single-store installation. */
    private function claimMasterAccount(Request $request, User $staff)
    {
        abort_unless((int) auth()->id() === (int) $staff->user_id, 403,
            'You can only designate your own signed-in administrator account.');
        abort_unless(strtolower((string) $staff->role?->role_name) === 'admin' && $staff->status === 'active', 403,
            'Only an active Administrator can become the Master Account.');

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        try {
            DB::transaction(function () use ($staff) {
                $lockedStaff = User::query()
                    ->with('role')
                    ->where('user_id', $staff->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (strtolower((string) $lockedStaff->role?->role_name) !== 'admin' || $lockedStaff->status !== 'active') {
                    throw ValidationException::withMessages([
                        'account' => 'Only an active Administrator can become the Master Account.',
                    ]);
                }

                if (User::query()->where('master_store_key', 'default')->exists()) {
                    throw ValidationException::withMessages([
                        'account' => 'A Master Account has already been configured for this store.',
                    ]);
                }

                $lockedStaff->master_store_key = 'default';
                $lockedStaff->save();
            });
        } catch (QueryException $exception) {
            // The unique database index is the final safeguard against concurrent claims.
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages([
                    'account' => 'A Master Account has already been configured for this store.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('setting.list')->with('success', 'Your account is now the protected Master Account for this store.');
    }

    /** The Master Account owner may update their own profile and password only. */
    private function updateMasterAccount(Request $request, User $staff)
    {
        $this->normalizeStaffInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:200', Rule::unique('users', 'username')->ignore($staff->user_id, 'user_id')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->user_id, 'user_id')],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($staff->user_id, 'user_id')],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:password', 'current_password'],
            'role_id' => ['prohibited'],
            'status' => ['prohibited'],
        ], [
            'current_password.required_with' => 'Enter your current password before setting a new password.',
            'current_password.current_password' => 'Your current password is incorrect.',
        ]);

        DB::transaction(function () use ($staff, $validated) {
            $lockedStaff = User::query()
                ->where('user_id', $staff->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedStaff->is_master_account, 409, 'The Master Account designation could not be verified.');
            abort_unless((int) auth()->id() === (int) $lockedStaff->user_id, 403);

            $lockedStaff->name = trim($validated['name']);
            $lockedStaff->username = trim($validated['username']);
            $lockedStaff->email = strtolower(trim($validated['email']));
            $lockedStaff->phone = trim($validated['phone']);

            if (! empty($validated['password'])) {
                $lockedStaff->password = Hash::make($validated['password']);
            }

            $lockedStaff->save();
        });

        return redirect()->route('setting.list')->with('success', 'Master Account profile updated successfully.');
    }

    /** Preserve audit history by deactivating, never hard-deleting, staff accounts. */
    public function deactivateStaffAccount(string $user_id)
    {
        $staff = $this->findStaffAccount($user_id);
        if ($staff->is_master_account) {
            throw ValidationException::withMessages([
                'status' => 'The Master Account cannot be deactivated.',
            ]);
        }
        $roleName = strtolower((string) $staff->role?->role_name);
        $this->protectLastAdministrator($staff, $roleName, 'inactive');

        $staff->status = 'inactive';
        $staff->save();

        return redirect()->route('setting.list')->with('success', 'Staff account deactivated. Historical sales and audit records were preserved.');
    }

    private function normalizeStaffInput(Request $request): void
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'username' => trim((string) $request->input('username', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => trim((string) $request->input('phone', '')),
        ]);
    }

    private function findStaffAccount(string $userId): User
    {
        return User::query()
            ->with('role')
            ->where('user_id', $userId)
            ->whereHas('role', function ($query) {
                $query->whereIn(DB::raw('LOWER(role_name)'), ['admin', 'cashier']);
            })
            ->firstOrFail();
    }

    private function ensureStaffRole(string $roleName): void
    {
        if (! in_array($roleName, ['admin', 'cashier'], true)) {
            throw ValidationException::withMessages([
                'role_id' => 'Only Administrator and Cashier roles can be managed in Settings.',
            ]);
        }
    }

    private function protectLastAdministrator(User $staff, string $newRoleName, string $newStatus): void
    {
        $isCurrentUser = (int) auth()->id() === (int) $staff->user_id;
        if ($isCurrentUser && ($newRoleName !== 'admin' || $newStatus !== 'active')) {
            throw ValidationException::withMessages([
                'status' => 'You cannot deactivate your own administrator account or remove your administrator access.',
            ]);
        }

        $oldRoleName = strtolower((string) $staff->role?->role_name);
        $isLeavingActiveAdminRole = $oldRoleName === 'admin'
            && $staff->status === 'active'
            && ($newRoleName !== 'admin' || $newStatus !== 'active');

        if ($isLeavingActiveAdminRole) {
            $activeAdmins = User::query()
                ->where('status', 'active')
                ->whereHas('role', fn ($query) => $query->whereRaw('LOWER(role_name) = ?', ['admin']))
                ->count();

            if ($activeAdmins <= 1) {
                throw ValidationException::withMessages([
                    'status' => 'The last active administrator cannot be deactivated or changed to cashier. Create another administrator first.',
                ]);
            }
        }
    }

    public function create()
    {
        $shop = Settings::query()->orderByDesc('id')->first();
        if ($shop) {
            return redirect()->route('setting.edit', $shop->id);
        }
        $deliveryFee = StoreDeliveryFee::current();
        return view('admin.meanleap.Add', compact('deliveryFee'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedSettings($request);
        $shop = Settings::query()->orderByDesc('id')->first() ?? new Settings();
        $this->saveSettings($shop, $validated, $request);

        return redirect()->route('setting.list')->with('success', 'Store profile created successfully.');
    }

    public function edit($id)
    {
        $shop = Settings::findOrFail($id);
        $deliveryFee = StoreDeliveryFee::current();
        return view('admin.meanleap.Edit', compact('shop', 'deliveryFee'));
    }

    public function update(Request $request, $id)
    {
        $shop = Settings::findOrFail($id);
        $validated = $this->validatedSettings($request);
        $this->saveSettings($shop, $validated, $request);

        return redirect()->route('setting.list')->with('success', 'Store profile updated successfully.');
    }

    public function delete($id)
    {
        return redirect()->route('setting.list')->with('error', 'The store profile cannot be deleted. Edit the profile instead.');
    }

    private function validatedSettings(Request $request): array
    {
        return $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'tel' => ['nullable', 'string', 'max:50'],
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=6000,max_height=6000'],
        ], [
            'shop_name.required' => 'Please enter the shop name.',
            'exchange_rate.required' => 'Please enter the USD to KHR exchange rate.',
            'delivery_fee.required' => 'Please enter the home delivery fee. Enter 0 for free delivery.',
            'delivery_fee.numeric' => 'The home delivery fee must be a valid number.',
            'delivery_fee.min' => 'The home delivery fee cannot be negative.',
            'exchange_rate.gt' => 'The exchange rate must be greater than zero.',
            'logo.image' => 'The shop logo must be a valid image.',
            'logo.max' => 'The shop logo must be 3 MB or smaller.',
        ]);
    }

    private function saveSettings(Settings $shop, array $validated, Request $request): void
    {
        $oldLogo = $shop->logo;
        $shop->shop_name = trim($validated['shop_name']);
        $shop->address = $validated['address'] ?? null;
        $shop->tel = $validated['tel'] ?? null;
        $shop->exchange_rate = $validated['exchange_rate'];
        $shop->delivery_fee = round((float) $validated['delivery_fee'], 2);

        $newLogo = null;
        if ($request->hasFile('logo')) {
            $newLogo = SecurePublicImageUpload::store($request->file('logo'), 'uploads', 'logo');
            $shop->logo = $newLogo;
        }

        try {
            $shop->save();
        } catch (Throwable $exception) {
            SecurePublicImageUpload::delete('uploads', $newLogo);
            throw $exception;
        }

        if ($newLogo && $oldLogo && $oldLogo !== $newLogo) {
            SecurePublicImageUpload::delete('uploads', $oldLogo);
        }
    }
}
