import unittest
from measurement import MeasurementGate


class MeasurementGateTest(unittest.TestCase):
    def test_requires_selected_patient_empty_scale_calibration_and_stable_reading(self):
        gate = MeasurementGate()
        gate.select(42)
        common = {'height_calibrated': True, 'weight_calibrated': True, 'weight_connected': True}
        self.assertIsNone(gate.feed({**common, 'weight_kg': 60, 'height_cm': 170}))
        gate.feed({**common, 'weight_kg': 0, 'height_cm': None})
        for _ in range(4):
            result = gate.feed({**common, 'weight_kg': 60.2, 'height_cm': 170.1})
        self.assertEqual(result, {'height_cm': 170.1, 'weight_kg': 60.2})
        gate.select(43)
        self.assertIsNone(gate.feed({**common, 'weight_kg': 60.2, 'height_cm': 170.1}))

    def test_rejects_uncalibrated_or_unstable_reading(self):
        gate = MeasurementGate()
        gate.select(42)
        common = {'height_calibrated': True, 'weight_calibrated': True, 'weight_connected': True}
        gate.feed({**common, 'weight_kg': 0, 'height_cm': None})
        self.assertIsNone(gate.feed({**common, 'height_calibrated': False, 'weight_kg': 70, 'height_cm': 180}))
        for weight in (70, 74, 71, 75):
            self.assertIsNone(gate.feed({**common, 'weight_kg': weight, 'height_cm': 180}))

    def test_height_only_without_load_cell(self):
        gate = MeasurementGate()
        gate.select(42)
        common = {'height_calibrated': True, 'weight_calibrated': False, 'weight_connected': False, 'weight_kg': None}
        gate.feed({**common, 'height_cm': None})
        for _ in range(4):
            result = gate.feed({**common, 'height_cm': 168.4})
        self.assertEqual(result, {'height_cm': 168.4})


if __name__ == '__main__':
    unittest.main()
