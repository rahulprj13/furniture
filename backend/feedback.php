<?php
// Admin Feedback Management - View all user feedback
session_start();

// Require admin auth
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// DB connection
include '../config/database.php';

// Handle delete before fetching
if (isset($_POST['delete_feedback'])) {
    $id = (int)$_POST['id'];
    $sql = "DELETE FROM feedback WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Optional: redirect to avoid resubmission
    header("Location: feedback.php?msg=deleted");
    exit;
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters (optional)
$search = trim($_GET['q'] ?? '');

$where = '';
$params = [];
$types = '';
if ($search !== '') {
    $where = 'WHERE f.name LIKE CONCAT("%", ?, "%") OR f.email LIKE CONCAT("%", ?, "%")';
    $types = 'ss';
    $params = [$search, $search];
}

// Count total
$total = 0;
$sqlCount = "SELECT COUNT(*) AS cnt FROM feedback f $where";
$stmt = mysqli_prepare($conn, $sqlCount);
if ($stmt) {
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) { $row = mysqli_fetch_assoc($res); $total = (int)$row['cnt']; }
    mysqli_stmt_close($stmt);
}

// Fetch page data (joins user for username if available)
$sql = "SELECT f.id, f.user_id, f.name, f.email, f.message, f.created_at,
               u.username
        FROM feedback f
        LEFT JOIN user u ON u.user_id = f.user_id
        $where
        ORDER BY f.created_at DESC
        LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    if ($types !== '') {
        $types2 = $types . 'ii';
        $params2 = array_merge($params, [$perPage, $offset]);
        mysqli_stmt_bind_param($stmt, $types2, ...$params2);
    } else {
        mysqli_stmt_bind_param($stmt, 'ii', $perPage, $offset);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = false;
}

$totalPages = max(1, (int)ceil($total / $perPage));
?>
<?php include './include/header.php'; ?>

<div class="container">
  <div class="topbar">
    <h2><i class="fa-solid fa-comment"></i> User Feedback</h2>
    <div class="search" style="position: relative;">
    <form method="get" action="feedback.php">

      <div class="search-wrapper">
        <input 
          type="text" 
          id="searchInput" 
          name="q" 
          placeholder="Search name or email"
          value="<?php echo htmlspecialchars($search); ?>"
        >
        
        <span 
          id="clearSearch" 
          class="clear-input-icon"
          style="display: <?php echo $search !== '' ? 'flex' : 'none'; ?>;"
        >&times;</span>
      </div>

      <button class="btn" type="submit">
        <i class="fa fa-search"></i> Search
      </button>

    </form>
  </div>

</div>

  <div class="card">
    <table>
      <thead>
        <tr>
          <th>Id</th>
          <th>User</th>
          <th>Name / Email</th>
          <th>Message</th>
          <th>Submitted</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result && mysqli_num_rows($result) > 0): $i = $offset + 1; ?>
          <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
              <td><?php echo $i++; ?></td>
              <td>
                <?php if (!empty($row['username'])): ?>
                  <span class="badge"><i class="fa fa-user"></i> <?php echo htmlspecialchars($row['username']); ?></span>
                <?php else: ?>
                  <span class="muted">Guest</span>
                <?php endif; ?>
              </td>
              <td>
                <div><?php echo htmlspecialchars($row['name']); ?></div>
                <div class="muted"><?php echo htmlspecialchars($row['email']); ?></div>
              </td>
              <td class="message"><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
              <td class="muted"><?php echo htmlspecialchars($row['created_at']); ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Are you sure you want to delete this feedback?');">
                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                  <button type="submit" name="delete_feedback" style="background-color:red; padding:7px 12px; color:white; border:none; border-radius:5px; cursor:pointer;">Delete</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="muted" style="text-align:center;padding:30px">No feedback found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="pagination">
    Pages:
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
      <?php if ($p === $page): ?>
        <span class="current"><?php echo $p; ?></span>
      <?php else: ?>
        <a href="feedback.php?page=<?php echo $p; ?><?php echo $search !== '' ? '&q=' . urlencode($search) : ''; ?>"><?php echo $p; ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
</div>

<?php include './include/footer.php'; ?>

<script>

    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearSearch');

    if (searchInput && clearBtn) {

      searchInput.addEventListener('input', () => {
        clearBtn.style.display = searchInput.value.length ? 'flex' : 'none';
      });

      clearBtn.addEventListener('click', (e) => {
        e.preventDefault();
        searchInput.value = '';
        clearBtn.style.display = 'none';
        searchInput.focus();
        searchInput.form.submit();
      });
    }

</script>





<style>

/* === Base Layout === */
.container {
  max-width: 1200px;
  margin: 40px auto;
  padding: 0 20px;
}

h2 {
  font-size: 1.8rem;
  margin: 10px 0 20px;
  color: #2d3748;
}

/* === Topbar (title + search) === */
.topbar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.search form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  width: 100%;
}

.search input {
  padding: 10px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  flex: 1;
  min-width: 200px;
  max-width: 300px;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #3498db;
  font-size: 1rem;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 10px 14px;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.3s;
}

.btn:hover {
  background: #2980b9;
}

.btn.secondary {
  background: #718096;
}

.btn.secondary:hover {
  background: #4a5568;
}

/* === Clear Search Button === */
/* Keep search bar items on ONE LINE */
.search-form {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: nowrap; /* <-- prevents 2 lines */
}

/* Wrapper so clear icon stays inside */
.search-wrapper {
  position: relative;
  width: 250px; /* Fixed width to avoid wrapping */
}

/* Input styling */
.search-wrapper input {
  width: 100%;
  padding: 10px 38px 10px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 1rem;
  box-sizing: border-box;
}

/* Clear icon */
.clear-input-icon {
  position: absolute;
  right: 10px;
  top: 42%;
  transform: translateY(-50%);
  width: 20px;
  height: 20px;
  /* border-radius: 50%; */
  /* background: #e2e8f0; */
  color: #2d3748;
  font-size: 2rem;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: 0.2s;
}

.clear-input-icon:hover {
  /* background: #cbd5e0; */
  transform: translateY(-50%) scale(1.1);
}



/* === Card & Table === */
.card {
  background: #fff;
  border: 1px solid #edf2f7;
  border-radius: 12px;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
  overflow-x: auto; /* ✅ allows scroll on small screens */
  margin-top: 20px;
}

table {
  width: 100%;
  min-width: 700px; /* Prevents table from shrinking too much */
  border-collapse: collapse;
}

th,
td {
  padding: 12px 14px;
  border-bottom: 1px solid #f1f5f9;
  text-align: left;
  vertical-align: top;
  font-size: 0.95rem;
}

thead th {
  background: #f8fafc;
  font-weight: 600;
}

tbody tr:hover {
  background: #fafafa;
}

.muted {
  color: #718096;
  font-size: 0.9rem;
}

.message {
  white-space: pre-wrap;
  word-wrap: break-word;
}

.badge {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 999px;
  background: #edf2f7;
  color: #4a5568;
  font-size: 0.8rem;
}

/* === Pagination === */
.pagination {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  justify-content: center;
  margin: 18px 0;
}

.pagination a,
.pagination .current {
  padding: 8px 12px;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  text-decoration: none;
  color: #2d3748;
  font-size: 0.95rem;
}

.pagination .current {
  background: #3498db;
  color: #fff;
  border-color: #3498db;
}

/* === Responsive Design === */
@media (max-width: 992px) {
  h1 {
    font-size: 1.6rem;
  }

  .search input {
    max-width: 100%;
  }

  table {
    min-width: 600px;
  }
}

@media (max-width: 768px) {
  .topbar {
    flex-direction: column;
    align-items: stretch;
    text-align: center;
  }

  .search form {
    flex-direction: column;
    gap: 10px;
  }

  .btn, .btn.secondary {
    width: 100%;
    justify-content: center;
  }

  .card {
    border-radius: 10px;
  }

  table {
    min-width: 500px;
  }
}

@media (max-width: 480px) {
  .container {
    margin: 20px auto;
    padding: 0 10px;
  }

  h1 {
    font-size: 1.4rem;
  }

  th, td {
    padding: 10px 8px;
    font-size: 0.85rem;
  }

  table {
    min-width: 400px;
  }

  .pagination a, .pagination .current {
    padding: 6px 10px;
    font-size: 0.85rem;
  }
}

  </style>