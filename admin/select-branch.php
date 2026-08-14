<?php
require_once __DIR__ . "/includes/business-auth.php";

business_login_check(false);

$pageTitle = "Select Branch";
$pageHeading = "Select Branch";

$branches = business_active_branches($pdo);
$error = "";

if (!business_user_has_all_branch_access()) {
    $assignedBranchId = (int)($_SESSION["business_assigned_branch_id"] ?? 0);

    if ($assignedBranchId > 0) {
        try {
            business_set_current_branch($pdo, $assignedBranchId);
            header("Location: dashboard.php");
            exit;
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        business_verify_csrf();
        $branchId = max(0, (int)($_POST["branch_id"] ?? 0));

        if ($branchId <= 0) {
            throw new RuntimeException("Select a branch.");
        }

        $branch = business_set_current_branch($pdo, $branchId);

        business_log_activity(
            $pdo,
            "Authentication",
            "Select Branch",
            "Selected branch " . $branch["branch_name"] . ".",
            (int)$branch["id"]
        );

        header("Location: dashboard.php");
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$branchUsage = [];

foreach ($branches as $branch) {
    $branchId = (int)$branch["id"];
    $branchUsage[$branchId] = [
        "customers" => (int)business_scalar(
            $pdo,
            "SELECT COUNT(*) FROM customers WHERE business_id = ? AND branch_id = ?",
            [business_current_id(), $branchId]
        ),
        "schemes" => (int)business_scalar(
            $pdo,
            "SELECT COUNT(*) FROM chit_schemes WHERE business_id = ? AND branch_id = ?",
            [business_current_id(), $branchId]
        ),
        "users" => (int)business_scalar(
            $pdo,
            "SELECT COUNT(*) FROM users WHERE business_id = ? AND branch_id = ?",
            [business_current_id(), $branchId]
        )
    ];
}

include __DIR__ . "/includes/business-header.php";
include __DIR__ . "/includes/business-sidebar.php";
?>

<div class="business-main-shell">
    <?php include __DIR__ . "/includes/business-topbar.php"; ?>

    <main class="business-page-content">
        <section class="branch-select-heading">
            <div>
                <span class="branch-select-label">
                    <i class="bi bi-buildings-fill"></i>
                    <?= business_auth_escape($_SESSION["business_name"]) ?>
                </span>

                <h1>Select your working branch</h1>
                <p>
                    All customers, schemes, bookings and collections will use the selected branch.
                    You can switch branches later from the topbar.
                </p>
            </div>
        </section>

        <?php if ($error !== ""): ?>
            <div class="branch-select-alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= business_auth_escape($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($branches): ?>
            <section class="branch-select-grid">
                <?php foreach ($branches as $branch): ?>
                    <?php $usage = $branchUsage[(int)$branch["id"]]; ?>

                    <form method="post" class="branch-select-card business-card">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= business_auth_escape(business_csrf_token()) ?>"
                        >
                        <input
                            type="hidden"
                            name="branch_id"
                            value="<?= (int)$branch["id"] ?>"
                        >

                        <div class="branch-select-card-head">
                            <span class="branch-select-icon">
                                <i class="bi bi-diagram-3-fill"></i>
                            </span>

                            <span class="branch-active-badge">
                                <i></i> Active
                            </span>
                        </div>

                        <h2><?= business_auth_escape($branch["branch_name"]) ?></h2>

                        <p>
                            <?= business_auth_escape($branch["branch_code"] ?: "No branch code") ?>
                            <?php if (!empty($branch["city"]) || !empty($branch["state"])): ?>
                                ·
                                <?= business_auth_escape(
                                    trim(
                                        ($branch["city"] ?: "") .
                                        (($branch["city"] && $branch["state"]) ? ", " : "") .
                                        ($branch["state"] ?: "")
                                    )
                                ) ?>
                            <?php endif; ?>
                        </p>

                        <div class="branch-select-usage">
                            <span>
                                <strong><?= number_format($usage["customers"]) ?></strong>
                                Customers
                            </span>

                            <span>
                                <strong><?= number_format($usage["schemes"]) ?></strong>
                                Schemes
                            </span>

                            <span>
                                <strong><?= number_format($usage["users"]) ?></strong>
                                Users
                            </span>
                        </div>

                        <button type="submit">
                            Continue with this branch
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <section class="branch-empty-card business-card">
                <i class="bi bi-diagram-3"></i>
                <h2>No active branches available</h2>
                <p>
                    A platform super administrator must create and activate at least one branch
                    before this business can continue.
                </p>
            </section>
        <?php endif; ?>
    </main>

    <style>
        .branch-select-heading {
            max-width: 790px;
            margin: 0 auto 23px;
            text-align: center;
        }

        .branch-select-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 10px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--primary) 18%, var(--border));
            border-radius: 999px;
            font-size: 8px;
            font-weight: 750;
        }

        .branch-select-heading h1 {
            margin: 15px 0 0;
            color: var(--heading);
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.035em;
        }

        .branch-select-heading p {
            max-width: 650px;
            margin: 10px auto 0;
            color: var(--secondary);
            line-height: 1.65;
            font-size: 10px;
        }

        .branch-select-alert {
            max-width: 900px;
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 0 auto 18px;
            padding: 11px 13px;
            color: var(--danger);
            background: color-mix(in srgb, var(--danger) 7%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--danger) 23%, var(--border));
            border-radius: 10px;
            font-size: 9px;
            font-weight: 650;
        }

        .branch-select-grid {
            max-width: 1040px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin: 0 auto;
        }

        .branch-select-card {
            min-width: 0;
            padding: 18px;
            text-align: left;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
        }

        .branch-select-card:hover {
            border-color: color-mix(in srgb, var(--primary) 32%, var(--border));
            box-shadow: 0 15px 34px color-mix(in srgb, var(--primary) 12%, transparent);
            transform: translateY(-3px);
        }

        .branch-select-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .branch-select-icon {
            width: 43px;
            height: 43px;
            display: grid;
            place-items: center;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
            border-radius: 11px;
            font-size: 17px;
        }

        .branch-active-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 8px;
            color: var(--success);
            background: color-mix(in srgb, var(--success) 9%, var(--card-bg));
            border-radius: 999px;
            font-size: 7px;
            font-weight: 750;
        }

        .branch-active-badge i {
            width: 5px;
            height: 5px;
            background: var(--success);
            border-radius: 50%;
        }

        .branch-select-card h2 {
            margin: 17px 0 0;
            overflow: hidden;
            color: var(--heading);
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 800;
        }

        .branch-select-card > p {
            min-height: 28px;
            margin: 7px 0 0;
            color: var(--muted);
            line-height: 1.5;
            font-size: 8px;
        }

        .branch-select-usage {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1px;
            margin: 16px 0;
            overflow: hidden;
            background: var(--border);
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .branch-select-usage span {
            min-width: 0;
            display: flex;
            flex-direction: column;
            padding: 10px 6px;
            color: var(--muted);
            background: var(--card-bg);
            text-align: center;
            font-size: 7px;
        }

        .branch-select-usage strong {
            margin-bottom: 4px;
            color: var(--heading);
            font-size: 12px;
        }

        .branch-select-card button {
            width: 100%;
            min-height: 37px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            color: #fff;
            background: var(--primary);
            border: 1px solid var(--primary);
            border-radius: var(--button-radius);
            cursor: pointer;
            font-size: 8px;
            font-weight: 750;
        }

        .branch-empty-card {
            max-width: 600px;
            margin: 0 auto;
            padding: 42px 25px;
            text-align: center;
        }

        .branch-empty-card > i {
            color: var(--muted);
            font-size: 38px;
        }

        .branch-empty-card h2 {
            margin: 15px 0 0;
            color: var(--heading);
            font-size: 14px;
        }

        .branch-empty-card p {
            max-width: 430px;
            margin: 9px auto 0;
            color: var(--secondary);
            line-height: 1.6;
            font-size: 9px;
        }

        @media (max-width: 1050px) {
            .branch-select-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 620px) {
            .branch-select-grid {
                grid-template-columns: 1fr;
            }

            .branch-select-heading h1 {
                font-size: 21px;
            }
        }
    </style>

    <?php include __DIR__ . "/includes/business-footer.php"; ?>
