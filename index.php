<?php

session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA — Expense Management</title>

    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>

    <div class="background-shape shape-one"></div>
    <div class="background-shape shape-two"></div>
    <div class="background-shape shape-three"></div>

    <header class="navbar">
        <a href="index.php" class="brand">ALORA</a>

        <nav>
            <a href="index.php" class="active">Home</a>
            <a href="#about">About</a>
            <a href="#features">Features</a>
        </nav>

        <div class="nav-right">
            <a href="login.php" class="login-card">
                <span class="nav-card-icon"></span>
                <span>Login</span>
            </a>

            <a href="register.php" class="register-card">
                <span>Register</span>
                <span class="register-arrow">→</span>
            </a>
        </div>
    </header>

    <main>

        <section class="hero">
            <div class="hero-content">

                <div class="eyebrow">
                    <span>✦</span>
                    YOUR MONEY, YOUR PEACE
                </div>

                <h1>
                    Spend with
                    <span>intention.</span>
                    <br>
                    Live with
                    <em>ease.</em>
                </h1>

                <p>
                    A beautiful little space for your money.
                    Track expenses, understand your habits,
                    and make every rupee feel intentional.
                </p>

                <div class="hero-actions">
                    <a href="login.php" class="main-btn">
                        Get started
                        <span>→</span>
                    </a>

                    <a href="#about" class="ghost-btn">
                        View my finances
                        <span>→</span>
                    </a>
                </div>

                <div class="hero-note">
                    <span>♡</span>
                    Small steps. Better habits. Happier money.
                </div>
            </div>

            <div class="finance-scene"></div>
        </section>

        <section class="intro" id="about">
            <div class="intro-symbol">✦</div>

            <div>
                <span class="section-label">MONEY, BUT DIFFERENT</span>

                <h2>
                    Your finances deserve
                    a little <i>softness.</i>
                </h2>

                <p>
                    Forget complicated spreadsheets and boring numbers.
                    ALORA makes managing your money visual,
                    simple, and surprisingly enjoyable.
                </p>
            </div>

            <div class="intro-flower">✿</div>
        </section>

        <section class="cards" id="features">

            <div class="feature-card spending">
                <div class="card-header">
                    <span>MONTHLY SPENDING</span>
                    <b>♡</b>
                </div>

                <div class="big-number">₹24,860</div>

                <p>you've spent this month</p>

                <div class="spending-bar">
                    <span></span>
                </div>

                <div class="bar-info">
                    <span>₹24.8k spent</span>
                    <strong>₹10.1k remaining</strong>
                </div>
            </div>

            <div class="feature-card mood">
                <div class="card-header">
                    <span>SPENDING MOOD</span>
                    <b>☼</b>
                </div>

                <div class="mood-title">
                    Calm
                    <span>✦</span>
                </div>

                <p>
                    You're spending
                    <strong>18%</strong> less
                    than you did last month.
                </p>

                <div class="mood-bars">
                    <i></i>
                    <i></i>
                    <i></i>
                    <i></i>
                    <i></i>
                    <i></i>
                    <i></i>
                    <i></i>
                    <i></i>
                </div>
            </div>

            <div class="feature-card achievement">
                <div class="card-header">
                    <span>LITTLE WIN</span>
                    <b>✧</b>
                </div>

                <div class="achievement-icon">♡</div>

                <h3>
                    7 days without
                    unnecessary spending.
                </h3>

                <p>Keep going. You're doing beautifully.</p>
            </div>

        </section>

        <section class="expenses-section">
            <div class="section-heading">
                <div>
                    <span class="section-label">YOUR MONEY JOURNAL</span>

                    <h2>
                        Recent <i>moments.</i>
                    </h2>
                </div>

                <button>View all →</button>
            </div>

            <div class="expense-list">

                <div class="expense-row">
                    <div class="expense-main">
                        <div class="expense-icon coffee">☕</div>

                        <div>
                            <strong>Morning coffee</strong>
                            <span>Food & drinks · Today</span>
                        </div>
                    </div>

                    <div class="expense-price">
                        <strong>− ₹420</strong>
                        <span>10:24 AM</span>
                    </div>
                </div>

                <div class="expense-row">
                    <div class="expense-main">
                        <div class="expense-icon travel">♡</div>

                        <div>
                            <strong>Uber ride</strong>
                            <span>Transport · Yesterday</span>
                        </div>
                    </div>

                    <div class="expense-price">
                        <strong>− ₹280</strong>
                        <span>8:12 PM</span>
                    </div>
                </div>

                <div class="expense-row">
                    <div class="expense-main">
                        <div class="expense-icon shopping">✿</div>

                        <div>
                            <strong>Something pretty</strong>
                            <span>Shopping · Yesterday</span>
                        </div>
                    </div>

                    <div class="expense-price">
                        <strong>− ₹1,249</strong>
                        <span>4:38 PM</span>
                    </div>
                </div>

                <div class="expense-row">
                    <div class="expense-main">
                        <div class="expense-icon income">↑</div>

                        <div>
                            <strong>Salary received</strong>
                            <span>Income · 2 days ago</span>
                        </div>
                    </div>

                    <div class="expense-price positive">
                        <strong>+ ₹82,000</strong>
                        <span>9:00 AM</span>
                    </div>
                </div>

            </div>
        </section>

        <section class="budget">
            <div class="budget-decoration">✿</div>

            <span class="section-label">YOUR MONTHLY INTENTION</span>

            <h2>
                Give your money
                a <i>direction.</i>
            </h2>

            <p>
                Your budget isn't a restriction.
                It's simply a little promise to yourself.
            </p>

            <div class="budget-circles">
                <div class="budget-circle">
                    <span>72%</span>
                    <small>FOOD</small>
                </div>

                <div class="budget-circle pink">
                    <span>48%</span>
                    <small>SHOPPING</small>
                </div>

                <div class="budget-circle green">
                    <span>31%</span>
                    <small>TRAVEL</small>
                </div>
            </div>

            <a href="login.php" class="main-btn">
                View my budget →
            </a>
        </section>

        <section class="final">
            <div class="final-stars">✦　✧　✦</div>

            <span class="section-label">ONE LAST LITTLE THOUGHT</span>

            <h2>
                You don't have to
                be <i>perfect.</i>
            </h2>

            <p>You just have to know where you're going.</p>

            <a href="login.php" class="main-btn">
                Start my money journey →
            </a>
        </section>

    </main>

    <footer>
        <div class="footer-brand">
            ALORA
        </div>

        <p>A calmer relationship with money.</p>
        <span>© 2026 ALORA</span>
    </footer>

</body>
</html>