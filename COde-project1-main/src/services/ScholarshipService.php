<?php
/**
 * Scholarship Service
 * Handles all scholarship-related operations
 */

require_once CONFIG_PATH . '/config.php';
require_once SRC_PATH . '/utils/ScholarshipSorter.php';
require_once SRC_PATH . '/models/ScholarshipTree.php';

class ScholarshipService {
    private $db;
    private $sorter;
    private $tree;

    public function __construct() {
        global $db;
        $this->db = $db;
        $this->sorter = new ScholarshipSorter();
        $this->tree = new ScholarshipTree();
    }

    /**
     * Gets all scholarships from database.
     *
     * @param string $orderBy Field to order by (optional)
     * @return array Array of scholarship records
     */
    public function getAllScholarships($orderBy = 'deadline ASC') {
        $sql = "SELECT * FROM scholarships ORDER BY $orderBy";
        return Database::getInstance()->select($sql);
    }

    /**
     * Gets a single scholarship by ID.
     *
     * @param int $id Scholarship ID
     * @return array|null Scholarship data or null if not found
     */
    public function getScholarshipById($id) {
        $sql = "SELECT * FROM scholarships WHERE id = ?";
        $result = Database::getInstance()->select($sql, [$id]);
        return $result ? $result[0] : null;
    }

    /**
     * Searches scholarships based on criteria.
     *
     * @param array $criteria Search criteria (level, field, deadline, search_term)
     * @return array Filtered scholarships
     */
    public function searchScholarships($criteria) {
        $sql = "SELECT * FROM scholarships WHERE 1=1";
        $params = [];

        if (!empty($criteria['level'])) {
            $sql .= " AND education_level = ?";
            $params[] = $criteria['level'];
        }

        if (!empty($criteria['field'])) {
            $sql .= " AND field = ?";
            $params[] = $criteria['field'];
        }

        if (!empty($criteria['deadline'])) {
            $sql .= " AND deadline >= ?";
            $params[] = $criteria['deadline'];
        }

        if (!empty($criteria['search_term'])) {
            $sql .= " AND (title LIKE ? OR provider LIKE ?)";
            $searchTerm = '%' . $criteria['search_term'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        return Database::getInstance()->select($sql, $params);
    }

    /**
     * Sorts scholarships by deadline.
     *
     * @param array $scholarships Array to sort
     * @return array Sorted scholarships
     */
    public function sortByDeadline($scholarships) {
        return $this->sorter->sortByDeadline($scholarships);
    }

    /**
     * Sorts scholarships by amount.
     *
     * @param array $scholarships Array to sort
     * @return array Sorted scholarships
     */
    public function sortByAmount($scholarships) {
        return $this->sorter->sortByAmount($scholarships);
    }

    /**
     * Adds a new scholarship.
     *
     * @param array $data Scholarship data
     * @return int|bool New scholarship ID or false on failure
     */
    public function addScholarship($data) {
        $sql = "INSERT INTO scholarships (title, provider, education_level, field, amount, deadline, eligibility, application_link, scholarship_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $params = [
            $data['title'],
            $data['provider'],
            $data['education_level'],
            $data['field'],
            $data['amount'],
            $data['deadline'],
            $data['eligibility'] ?? '',
            $data['application_link'] ?? '',
            $data['scholarship_type'] ?? 'Merit-based'
        ];

        return Database::getInstance()->insert($sql, $params);
    }

    /**
     * Updates an existing scholarship.
     *
     * @param int $id Scholarship ID
     * @param array $data Updated scholarship data
     * @return bool Success status
     */
    public function updateScholarship($id, $data) {
        $sql = "UPDATE scholarships SET
                title=?, provider=?, education_level=?, field=?, amount=?, deadline=?,
                eligibility=?, application_link=?, scholarship_type=?
                WHERE id=?";

        $params = [
            $data['title'],
            $data['provider'],
            $data['education_level'],
            $data['field'],
            $data['amount'],
            $data['deadline'],
            $data['eligibility'] ?? '',
            $data['application_link'] ?? '',
            $data['scholarship_type'] ?? 'Merit-based',
            $id
        ];

        return Database::getInstance()->update($sql, $params) > 0;
    }

    /**
     * Deletes a scholarship.
     *
     * @param int $id Scholarship ID
     * @return bool Success status
     */
    public function deleteScholarship($id) {
        $sql = "DELETE FROM scholarships WHERE id = ?";
        return Database::getInstance()->delete($sql, [$id]) > 0;
    }

    /**
     * Gets filter options for dropdowns.
     *
     * @return array Available levels and fields
     */
    public function getFilterOptions() {
        $levels = Database::getInstance()->select("SELECT DISTINCT education_level as value FROM scholarships ORDER BY education_level");
        $fields = Database::getInstance()->select("SELECT DISTINCT field as value FROM scholarships ORDER BY field");

        return [
            'levels' => array_column($levels, 'value'),
            'fields' => array_column($fields, 'value')
        ];
    }

    /**
     * Gets scholarship statistics.
     *
     * @return array Statistics data
     */
    public function getStatistics() {
        $total = Database::getInstance()->select("SELECT COUNT(*) as count FROM scholarships")[0]['count'];
        $totalUsers = Database::getInstance()->select("SELECT COUNT(*) as count FROM users")[0]['count'];
        $totalBookmarks = Database::getInstance()->select("SELECT COUNT(*) as count FROM bookmarks")[0]['count'];

        return [
            'total_scholarships' => $total,
            'total_users' => $totalUsers,
            'total_bookmarks' => $totalBookmarks
        ];
    }
}
?>