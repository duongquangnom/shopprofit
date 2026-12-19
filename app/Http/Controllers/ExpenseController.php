<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopId();
        $query = Expense::where('shop_id', $shopId);

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('month')) {
            [$year, $month] = array_pad(explode('-', $request->string('month')->toString()), 2, null);
            if ($year && $month) {
                $query->whereYear('expense_date', (int) $year)
                      ->whereMonth('expense_date', (int) $month);
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $totalExpense = (float) (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('expenses.index', compact('expenses', 'totalExpense'));
    }

    public function create()
    {
        return view('expenses.create');
    }

    public function store(Request $request)
    {
        $shopId = $this->currentShopId();
        $validated = $this->validateExpense($request);

        Expense::create([
            'shop_id' => $shopId,
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('expenses.index')->with('success', 'Đã ghi nhận khoản chi phí mới!');
    }

    public function edit(Expense $expense)
    {
        abort_if($expense->shop_id !== $this->currentShopId(), 403);

        return view('expenses.edit', compact('expense'));
    }

    public function update(Request $request, Expense $expense)
    {
        abort_if($expense->shop_id !== $this->currentShopId(), 403);
        $validated = $this->validateExpense($request);

        $expense->update($validated);

        return redirect()->route('expenses.index')->with('success', 'Đã cập nhật khoản chi phí!');
    }

    public function destroy(Expense $expense)
    {
        abort_if($expense->shop_id !== $this->currentShopId(), 403);
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Đã xóa khoản chi phí!');
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:0'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Vui lòng nhập nội dung chi phí.',
            'amount.required' => 'Vui lòng nhập số tiền.',
            'expense_date.required' => 'Vui lòng chọn ngày chi.',
        ]);
    }
}
