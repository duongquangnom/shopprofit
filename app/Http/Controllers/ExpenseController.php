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

        $category = $this->queryString($request, 'category');
        if ($category !== '' && array_key_exists($category, Expense::CATEGORIES)) {
            $query->where('category', $category);
        }

        $monthInput = $this->queryString($request, 'month');
        if ($monthInput !== '' && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $monthInput, $matches)) {
            $query->whereYear('expense_date', (int) $matches[1])
                  ->whereMonth('expense_date', (int) $matches[2]);
        }

        $search = $this->queryString($request, 'search');
        if ($search !== '') {
            $escaped = $this->escapeLike($search);
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                  ->orWhere('description', 'like', "%{$escaped}%");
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
        $this->authorize('update', $expense);

        return view('expenses.edit', compact('expense'));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorize('update', $expense);
        $validated = $this->validateExpense($request);

        $expense->update($validated);

        return redirect()->route('expenses.index')->with('success', 'Đã cập nhật khoản chi phí!');
    }

    public function destroy(Expense $expense)
    {
        $this->authorize('delete', $expense);
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Đã xóa khoản chi phí!');
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Vui lòng nhập nội dung chi phí.',
            'amount.required' => 'Vui lòng nhập số tiền.',
            'expense_date.required' => 'Vui lòng chọn ngày chi.',
        ]);
    }
}
