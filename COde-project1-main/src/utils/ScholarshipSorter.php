<?php
/**
 * Scholarship Sorter Utility
 * Implements quicksort algorithm for scholarship sorting
 */

class ScholarshipSorter {
    /**
     * Sorts an array of scholarships by deadline in ascending order using quicksort.
     *
     * @param array &$scholarships Reference to array of scholarship arrays
     * @param int $low Starting index
     * @param int $high Ending index
     * @return array Sorted scholarships array
     */
    public function sortByDeadline(&$scholarships, $low = 0, $high = null) {
        if ($high === null) {
            $high = count($scholarships) - 1;
        }

        if ($low < $high) {
            $pi = $this->partitionDeadline($scholarships, $low, $high);
            $this->sortByDeadline($scholarships, $low, $pi - 1);
            $this->sortByDeadline($scholarships, $pi + 1, $high);
        }

        return $scholarships;
    }

    /**
     * Partitions array around pivot for deadline sort.
     */
    private function partitionDeadline(&$arr, $low, $high) {
        $pivot = strtotime($arr[$high]['deadline']);
        $i = $low - 1;

        for ($j = $low; $j < $high; $j++) {
            if (strtotime($arr[$j]['deadline']) < $pivot) {
                $i++;
                $this->swap($arr, $i, $j);
            }
        }

        $this->swap($arr, $i + 1, $high);
        return $i + 1;
    }

    /**
     * Sorts scholarships by amount in descending order using quicksort.
     */
    public function sortByAmount(&$scholarships, $low = 0, $high = null) {
        if ($high === null) {
            $high = count($scholarships) - 1;
        }

        if ($low < $high) {
            $pi = $this->partitionAmount($scholarships, $low, $high);
            $this->sortByAmount($scholarships, $low, $pi - 1);
            $this->sortByAmount($scholarships, $pi + 1, $high);
        }

        return $scholarships;
    }

    /**
     * Partitions array around pivot for amount sort (descending).
     */
    private function partitionAmount(&$arr, $low, $high) {
        $pivot = $arr[$high]['amount'];
        $i = $low - 1;

        for ($j = $low; $j < $high; $j++) {
            if ($arr[$j]['amount'] > $pivot) {
                $i++;
                $this->swap($arr, $i, $j);
            }
        }

        $this->swap($arr, $i + 1, $high);
        return $i + 1;
    }

    /**
     * Swaps two elements in array.
     */
    private function swap(&$arr, $i, $j) {
        $temp = $arr[$i];
        $arr[$i] = $arr[$j];
        $arr[$j] = $temp;
    }
}
?>